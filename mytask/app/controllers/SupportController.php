<?php
class SupportController
{
    public function index(): void
    {
        $t = require_tenant('support');
        render('app/support/index', ['title' => 'Support', 'tickets' => rows('SELECT t.*, (SELECT COUNT(*) FROM support_messages m WHERE m.ticket_id=t.id AND m.is_internal=0) n FROM support_tickets t WHERE t.tenant_id=? ORDER BY t.updated_at DESC', [$t['id']])]);
    }

    public function create(): void
    {
        $t = require_tenant('support');
        if (method() === 'POST') {
            if (!rate_limit('ticket:' . $t['id'], 10, 3600)) { flash('error', 'Too many tickets – please wait a little.'); back(); }
            $subject = trim((string) input('subject')); $body = trim((string) input('body'));
            if ($subject === '' || $body === '') { keep_old(); flash('error', 'Subject and message are required.'); back(); }
            $id = insert('support_tickets', ['tenant_id' => $t['id'], 'user_id' => current_user()['id'], 'subject' => mb_substr($subject, 0, 190),
                'priority' => in_array(input('priority'), ['low', 'normal', 'high', 'urgent'], true) ? input('priority') : 'normal', 'status' => 'open']);
            insert('support_messages', ['ticket_id' => $id, 'user_id' => current_user()['id'], 'body' => $body]);
            NotificationService::platformEmail(setting('platform_email'), "[Support] {$t['name']}: $subject", $body . "\n\n" . url('/admin/support/' . $id), 'ticket:' . $id, (int) $t['id']);
            flash('success', 'Ticket created. We usually reply within one business day.');
            redirect('/app/support/' . $id);
        }
        render('app/support/create', ['title' => 'New support ticket']);
    }

    public function show(string $id): void
    {
        $t = require_tenant('support');
        $tk = row('SELECT * FROM support_tickets WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        if (!$tk) abort(404);
        if (method() === 'POST' && ($b = trim((string) input('body')))) {
            insert('support_messages', ['ticket_id' => $tk['id'], 'user_id' => current_user()['id'], 'body' => $b]);
            update('support_tickets', ['status' => input('close') ? 'resolved' : 'open'], 'id=?', [$tk['id']]);
            redirect('/app/support/' . $tk['id']);
        }
        render('app/support/show', ['title' => $tk['subject'], 'tk' => $tk, 'admin' => false,
            'messages' => rows('SELECT m.*, u.name, u.is_super_admin FROM support_messages m LEFT JOIN users u ON u.id=m.user_id WHERE m.ticket_id=? AND m.is_internal=0 ORDER BY m.id', [$tk['id']])]);
    }

    // ---------------------------------------------------------------- platform side
    public function adminIndex(): void
    {
        require_super('support');
        $st = (string) input('status', 'open');
        $sql = 'SELECT t.*, tn.name tenant_name, u.name user_name, a.name assignee FROM support_tickets t LEFT JOIN tenants tn ON tn.id=t.tenant_id LEFT JOIN users u ON u.id=t.user_id LEFT JOIN users a ON a.id=t.assigned_to';
        $p = [];
        if ($st !== 'all') { $sql .= ' WHERE t.status=?'; $p[] = $st; }
        render('admin/support/index', ['title' => 'Support tickets', 'status' => $st, 'page' => paginate($sql . ' ORDER BY FIELD(t.priority,"urgent","high","normal","low"), t.updated_at DESC', $p, 30)], 'admin');
    }

    public function adminShow(string $id): void
    {
        $u = require_super('support');
        $tk = row('SELECT t.*, tn.name tenant_name, tn.slug FROM support_tickets t LEFT JOIN tenants tn ON tn.id=t.tenant_id WHERE t.id=?', [(int) $id]);
        if (!$tk) abort(404);
        if (method() === 'POST') {
            if ($b = trim((string) input('body'))) {
                insert('support_messages', ['ticket_id' => $tk['id'], 'user_id' => $u['id'], 'body' => $b, 'is_internal' => checkbox('is_internal')]);
                if (!checkbox('is_internal')) {
                    $owner = row('SELECT u.email, u.name FROM users u WHERE u.id=?', [$tk['user_id']]);
                    if ($owner) NotificationService::platformEmail($owner['email'], "Re: {$tk['subject']}", "Hi {$owner['name']},\n\n$b\n\nView the conversation: " . url('/app/support/' . $tk['id']), null, (int) $tk['tenant_id']);
                }
            }
            update('support_tickets', ['status' => in_array(input('status'), ['open', 'pending', 'resolved', 'closed'], true) ? input('status') : $tk['status'],
                'priority' => in_array(input('priority'), ['low', 'normal', 'high', 'urgent'], true) ? input('priority') : $tk['priority'], 'assigned_to' => input_int('assigned_to')], 'id=?', [$tk['id']]);
            redirect('/admin/support/' . $tk['id']);
        }
        render('app/support/show', ['title' => $tk['subject'], 'tk' => $tk, 'admin' => true,
            'staff' => rows('SELECT id, name FROM users WHERE is_super_admin=1'),
            'messages' => rows('SELECT m.*, u.name, u.is_super_admin FROM support_messages m LEFT JOIN users u ON u.id=m.user_id WHERE m.ticket_id=? ORDER BY m.id', [$tk['id']])], 'admin');
    }
}
