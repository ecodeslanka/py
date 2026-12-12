<?php
/** Photography / event-business workflow: enquiries -> quotations -> bookings -> deliverables. */
class PhotoController
{
    private function enq(array $t, string $id): array
    {
        $e = row('SELECT e.*, c.name customer_name, c.phone customer_phone, c.email customer_email FROM enquiries e LEFT JOIN customers c ON c.id=e.customer_id WHERE e.id=? AND e.tenant_id=?', [(int) $id, $t['id']]);
        if (!$e) abort(404, 'Enquiry not found.');
        return $e;
    }
    private function quote(array $t, string $id): array
    {
        $q = row('SELECT * FROM quotations WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        if (!$q) abort(404, 'Quotation not found.');
        return $q;
    }
    public static function enquiryStatuses(): array
    {
        return tcfg('enquiry_statuses', ['new' => 'New', 'contacted' => 'Contacted', 'in_progress' => 'In progress', 'quoted' => 'Quoted', 'converted' => 'Converted', 'lost' => 'Lost', 'closed' => 'Closed']);
    }

    // ---------------------------------------------------------------- enquiries
    public function enquiries(): void
    {
        $t = require_tenant('enquiries.view');
        $sql = 'SELECT e.*, c.name customer_name, c.phone customer_phone, s.name assignee, sv.name service_name FROM enquiries e LEFT JOIN customers c ON c.id=e.customer_id
                LEFT JOIN staff s ON s.id=e.assigned_to LEFT JOIN services sv ON sv.id=e.service_id WHERE e.tenant_id=?';
        $p = [$t['id']];
        $status = (string) input('status', 'open');
        if ($status === 'open') $sql .= ' AND e.status IN ("new","contacted","in_progress","quoted")';
        elseif ($status !== 'all') { $sql .= ' AND e.status=?'; $p[] = $status; }
        if ($s = trim((string) input('q'))) { $sql .= ' AND (c.name LIKE ? OR c.phone LIKE ? OR e.subject LIKE ? OR e.venue LIKE ?)'; array_push($p, "%$s%", "%$s%", "%$s%", "%$s%"); }
        if (input('source')) { $sql .= ' AND e.source=?'; $p[] = input('source'); }
        $sql .= ' ORDER BY (e.follow_up_date IS NULL), e.follow_up_date, e.id DESC';
        $counts = [];
        foreach (rows('SELECT status, COUNT(*) n FROM enquiries WHERE tenant_id=? GROUP BY status', [$t['id']]) as $r) $counts[$r['status']] = (int) $r['n'];
        render('app/photo/enquiries', ['title' => 'Enquiries', 'page' => paginate($sql, $p, 30), 'status' => $status, 'counts' => $counts, 'statuses' => self::enquiryStatuses()]);
    }

    public function enquiryForm(): void
    {
        $t = require_tenant('enquiries.create');
        $tid = (int) $t['id'];
        if (method() === 'POST') {
            require_writable();
            $cid = input_int('customer_id');
            if ($cid && !val('SELECT id FROM customers WHERE id=? AND tenant_id=?', [$cid, $tid])) $cid = null;
            if (!$cid) {
                if (!input('customer_name')) { keep_old(); flash('error', 'Customer name is required.'); back(); }
                $cid = BookingService::findOrCreateCustomer($tid, ['name' => input('customer_name'), 'phone' => input('customer_phone'), 'email' => input('customer_email'), 'source' => 'enquiry']);
            }
            $id = insert('enquiries', ['tenant_id' => $tid, 'customer_id' => $cid, 'source' => in_array(input('source'), ['manual', 'phone', 'whatsapp', 'social', 'referral', 'contact_page', 'booking_page'], true) ? input('source') : 'phone',
                'service_id' => input_int('service_id') && val('SELECT id FROM services WHERE id=? AND tenant_id=?', [input_int('service_id'), $tid]) ? input_int('service_id') : null,
                'subject' => input('subject'), 'event_type' => input('event_type'), 'event_date' => input('event_date') ?: null, 'event_end_date' => input('event_end_date') ?: null,
                'start_time' => input('start_time') ?: null, 'end_time' => input('end_time') ?: null, 'venue' => input('venue'), 'budget_range' => input('budget_range'),
                'guest_count' => input_int('guest_count'), 'message' => input('message'), 'status' => 'new', 'assigned_to' => input_int('assigned_to'), 'follow_up_date' => input('follow_up_date') ?: null]);
            audit('enquiry.created', 'enquiry', $id);
            clear_old();
            flash('success', 'Enquiry recorded.');
            redirect('/app/enquiries/' . $id);
        }
        render('app/photo/enquiry_form', ['title' => 'New enquiry',
            'services' => rows('SELECT id, name FROM services WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1 ORDER BY name', [$tid]),
            'staff' => rows('SELECT id, name FROM staff WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name', [$tid]),
            'customers' => rows('SELECT id, name, phone FROM customers WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name LIMIT 500', [$tid])]);
    }

    public function enquiry(string $id): void
    {
        $t = require_tenant('enquiries.view');
        $e = $this->enq($t, $id);
        $tid = (int) $t['id'];
        $conflicts = [];
        if ($e['event_date']) {
            $s = to_utc($e['event_date'] . ' ' . ($e['start_time'] ?: '00:00'));
            $en = to_utc(($e['event_end_date'] ?: $e['event_date']) . ' ' . ($e['end_time'] ?: '23:59'));
            $conflicts = rows('SELECT b.id, b.reference, b.start_at, b.end_at, b.status, c.name FROM bookings b LEFT JOIN customers c ON c.id=b.customer_id
                               WHERE b.tenant_id=? AND b.deleted_at IS NULL AND b.status NOT IN ("cancelled","refunded","lost","no_show") AND b.start_at < ? AND b.end_at > ?', [$tid, $en, $s]);
        }
        render('app/photo/enquiry', ['title' => 'Enquiry #' . $e['id'], 'e' => $e, 'conflicts' => $conflicts, 'statuses' => self::enquiryStatuses(),
            'form' => jdec($e['form_data']),
            'quotations' => rows('SELECT * FROM quotations WHERE enquiry_id=? AND tenant_id=? ORDER BY id DESC', [$e['id'], $tid]),
            'files' => rows('SELECT * FROM media_files WHERE tenant_id=? AND owner_type="enquiry" AND owner_id=?', [$tid, $e['id']]),
            'staff' => rows('SELECT id, name FROM staff WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name', [$tid]),
            'services' => rows('SELECT id, name FROM services WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name', [$tid])]);
    }

    public function enquiryUpdate(string $id): void
    {
        $t = require_tenant('enquiries.edit');
        require_writable();
        $e = $this->enq($t, $id);
        $status = array_key_exists((string) input('status'), self::enquiryStatuses()) ? input('status') : $e['status'];
        $hold = null;
        if (input('hold_hours') && $e['event_date']) $hold = gmdate('Y-m-d H:i:s', time() + max(1, (int) input('hold_hours')) * 3600);
        update('enquiries', ['status' => $status, 'assigned_to' => input_int('assigned_to'), 'follow_up_date' => input('follow_up_date') ?: null,
            'internal_notes' => input('internal_notes'), 'event_date' => input('event_date') ?: $e['event_date'], 'venue' => input('venue') ?? $e['venue'],
            'service_id' => input_int('service_id') ?: $e['service_id'], 'hold_expires_at' => $hold ?? $e['hold_expires_at']], 'id=? AND tenant_id=?', [$e['id'], $t['id']]);
        audit('enquiry.updated', 'enquiry', (int) $e['id'], ['status' => $status]);
        flash('success', 'Enquiry updated.' . ($hold ? ' Date provisionally held until ' . nice_dt($hold) . '.' : ''));
        redirect('/app/enquiries/' . $e['id']);
    }

    /** Convert an enquiry to a quotation draft, or directly to a booking. */
    public function enquiryConvert(string $id): void
    {
        $t = require_tenant('enquiries.edit');
        require_writable();
        $e = $this->enq($t, $id);
        if (input('to') === 'booking') {
            try {
                $svc = $e['service_id'] ? [(int) $e['service_id']] : [];
                $b = BookingService::create($t, ['customer_id' => $e['customer_id'], 'service_ids' => $svc, 'enquiry_id' => $e['id'],
                    'booking_type' => $e['event_end_date'] && $e['event_end_date'] !== $e['event_date'] ? 'multi_day' : 'event',
                    'date' => $e['event_date'] ?: today_local(), 'time' => substr($e['start_time'] ?: '09:00', 0, 5), 'end_date' => $e['event_end_date'] ?: $e['event_date'],
                    'end_time' => substr($e['end_time'] ?: '18:00', 0, 5), 'venue' => $e['venue'], 'event_type' => $e['event_type'], 'guest_count' => $e['guest_count'],
                    'customer_notes' => $e['message'], 'source' => 'enquiry', 'allow_no_service' => true], 'user', (int) current_user()['id']);
                update('enquiries', ['status' => 'converted', 'converted_booking_id' => $b['id']], 'id=?', [$e['id']]);
                flash('success', 'Booking ' . $b['reference'] . ' created from enquiry.');
                redirect('/app/bookings/' . $b['id']);
            } catch (DomainException $ex) { flash('error', $ex->getMessage()); redirect('/app/enquiries/' . $e['id']); }
        }
        if (!module_on('quotations')) { flash('error', 'Quotations are not enabled for your plan.'); redirect('/app/enquiries/' . $e['id']); }
        redirect('/app/quotations/new?enquiry_id=' . $e['id']);
    }

    // ---------------------------------------------------------------- quotations
    public function quotations(): void
    {
        $t = require_tenant('quotations.view');
        $sql = 'SELECT q.*, c.name customer_name FROM quotations q LEFT JOIN customers c ON c.id=q.customer_id WHERE q.tenant_id=?';
        $p = [$t['id']];
        if (input('status')) { $sql .= ' AND q.status=?'; $p[] = input('status'); } else $sql .= ' AND q.status<>"superseded"';
        $sql .= ' ORDER BY q.id DESC';
        render('app/photo/quotations', ['title' => 'Quotations', 'page' => paginate($sql, $p, 30)]);
    }

    public function quotationForm(?string $id = null): void
    {
        $t = require_tenant($id ? 'quotations.edit' : 'quotations.create');
        $tid = (int) $t['id'];
        $q = $id ? $this->quote($t, $id) : null;
        if ($q && $q['status'] !== 'draft') { flash('warn', 'Sent quotations cannot be edited – create a revision instead.'); redirect('/app/quotations/' . $q['id']); }
        $enq = !$q && input_int('enquiry_id') ? row('SELECT * FROM enquiries WHERE id=? AND tenant_id=?', [input_int('enquiry_id'), $tid]) : null;
        if (method() === 'POST') {
            require_writable();
            $items = [];
            foreach ((array) ($_POST['items'] ?? []) as $it) {
                if (trim((string) ($it['description'] ?? '')) === '') continue;
                $items[] = ['description' => mb_substr(trim($it['description']), 0, 255), 'qty' => max(0, (float) ($it['qty'] ?? 1)), 'unit_price' => (float) ($it['unit_price'] ?? 0)];
            }
            if (!$items) { flash('error', 'Add at least one line item.'); back(); }
            $cid = input_int('customer_id');
            if (!$cid || !val('SELECT id FROM customers WHERE id=? AND tenant_id=?', [$cid, $tid])) { flash('error', 'Choose a customer.'); back(); }
            $tot = QuotationService::totals($items, (float) input('discount'), (float) input('travel_fee'), (float) input('tax_pct'));
            $data = ['customer_id' => $cid, 'service_id' => input_int('service_id') && val('SELECT id FROM services WHERE id=? AND tenant_id=?', [input_int('service_id'), $tid]) ? input_int('service_id') : null,
                'title' => input('title'), 'event_date' => input('event_date') ?: null, 'event_end_date' => input('event_end_date') ?: null, 'venue' => input('venue'),
                'valid_until' => input('valid_until') ?: null, 'tax_pct' => (float) input('tax_pct'), 'deposit_required' => input_dec('deposit_required'),
                'currency' => $t['currency'], 'notes' => input('notes'), 'terms' => input('terms')] + $tot;
            $qid = transaction(function () use ($q, $data, $tid, $items) {
                if ($q) { update('quotations', $data, 'id=? AND tenant_id=?', [$q['id'], $tid]); $qid = (int) $q['id']; }
                else {
                    $data += ['tenant_id' => $tid, 'enquiry_id' => input_int('enquiry_id') ?: null, 'number' => QuotationService::nextNumber($tid), 'revision' => 1,
                        'token' => token(24), 'status' => 'draft', 'created_by' => current_user()['id']];
                    $qid = insert('quotations', $data);
                }
                q('DELETE FROM quotation_items WHERE quotation_id=?', [$qid]);
                foreach ($items as $it) insert('quotation_items', $it + ['quotation_id' => $qid, 'total' => round($it['qty'] * $it['unit_price'], 2)]);
                return $qid;
            });
            if (!$q && input_int('enquiry_id')) update('enquiries', ['status' => 'in_progress'], 'id=? AND tenant_id=? AND status IN ("new","contacted")', [input_int('enquiry_id'), $tid]);
            audit($q ? 'quotation.updated' : 'quotation.created', 'quotation', $qid);
            if (input('send')) { $qq = $this->quote($t, (string) $qid); QuotationService::send($t, $qq); flash('success', 'Quotation sent to the customer.'); }
            else flash('success', 'Quotation saved as draft.');
            redirect('/app/quotations/' . $qid);
        }
        $items = $q ? rows('SELECT * FROM quotation_items WHERE quotation_id=?', [$q['id']]) : [];
        $pkg = null;
        $pre = !$q ? ($enq['service_id'] ?? null) ?: input_int('service_id') : null;
        if (!$items && $pre) $pkg = row('SELECT * FROM services WHERE id=? AND tenant_id=? AND deleted_at IS NULL', [$pre, $tid]);
        if ($pkg) {
            $items[] = ['description' => $pkg['name'] . ($pkg['coverage_hours'] !== null ? ' – ' . (float) $pkg['coverage_hours'] . 'h coverage' : ''), 'qty' => 1, 'unit_price' => (float) $pkg['price'] - (float) $pkg['discount']];
            if ($pkg['deposit_type'] === 'percent') $pkg['deposit_value'] = round(((float) $pkg['price'] - (float) $pkg['discount']) * (float) $pkg['deposit_value'] / 100, 2);
            $pkg['deposit_type'] = $pkg['deposit_type'] === 'none' ? 'none' : 'fixed';
        }
        render('app/photo/quotation_form', ['title' => $q ? 'Edit quotation ' . $q['number'] : 'New quotation', 'q' => $q, 'enq' => $enq, 'items' => $items, 'pkg' => $pkg, 'pickerJson' => PackageService::pickerJson($tid),
            'customers' => rows('SELECT id, name, phone FROM customers WHERE tenant_id=? AND deleted_at IS NULL ORDER BY name LIMIT 1000', [$tid]),
            'services' => rows('SELECT id, name, price, discount, kind, deposit_type, deposit_value, terms FROM services WHERE tenant_id=? AND deleted_at IS NULL AND is_active=1 ORDER BY kind="package" DESC, name', [$tid])]);
    }

    public function quotation(string $id): void
    {
        $t = require_tenant('quotations.view');
        $q = $this->quote($t, $id);
        render('app/photo/quotation', ['title' => 'Quotation ' . $q['number'], 'q' => $q,
            'items' => rows('SELECT * FROM quotation_items WHERE quotation_id=?', [$q['id']]),
            'customer' => row('SELECT * FROM customers WHERE id=?', [$q['customer_id']]),
            'revisions' => rows('SELECT id, revision, status, total, created_at FROM quotations WHERE tenant_id=? AND number=? ORDER BY revision', [$t['id'], $q['number']])]);
    }

    public function quotationSend(string $id): void
    {
        $t = require_tenant('quotations.edit');
        require_writable();
        $q = $this->quote($t, $id);
        if (!in_array($q['status'], ['draft', 'sent'], true)) { flash('error', 'This quotation cannot be sent.'); back(); }
        QuotationService::send($t, $q);
        audit('quotation.sent', 'quotation', (int) $q['id']);
        flash('success', 'Quotation sent. Share link: ' . url('/quote/' . $q['token']));
        redirect('/app/quotations/' . $q['id']);
    }

    /** Create a new revision (old one is superseded, history kept). */
    public function quotationRevise(string $id): void
    {
        $t = require_tenant('quotations.edit');
        require_writable();
        $q = $this->quote($t, $id);
        if ($q['status'] === 'accepted') { flash('error', 'Accepted quotations cannot be revised.'); back(); }
        $new = transaction(function () use ($q, $t) {
            $data = $q; unset($data['id']);
            $data = array_merge($data, ['revision' => (int) val('SELECT MAX(revision) FROM quotations WHERE tenant_id=? AND number=?', [$t['id'], $q['number']]) + 1,
                'parent_id' => $q['id'], 'token' => token(24), 'status' => 'draft', 'sent_at' => null, 'accepted_at' => null, 'booking_id' => null,
                'created_by' => current_user()['id'], 'created_at' => now_utc(), 'updated_at' => now_utc()]);
            $nid = insert('quotations', $data);
            foreach (rows('SELECT description, qty, unit_price, total FROM quotation_items WHERE quotation_id=?', [$q['id']]) as $it) insert('quotation_items', $it + ['quotation_id' => $nid]);
            update('quotations', ['status' => 'superseded'], 'id=?', [$q['id']]);
            return $nid;
        });
        audit('quotation.revised', 'quotation', $new, ['from' => $q['id']]);
        flash('success', 'Revision created. Edit it and send again.');
        redirect('/app/quotations/' . $new . '/edit');
    }

    public function quotationAccept(string $id): void
    {
        $t = require_tenant('quotations.edit');
        require_writable();
        $q = $this->quote($t, $id);
        try {
            $b = QuotationService::accept($t, $q, 'user', (int) current_user()['id']);
            flash('success', 'Quotation accepted – booking ' . $b['reference'] . ' created.');
            redirect('/app/bookings/' . $b['id']);
        } catch (DomainException $e) { flash('error', $e->getMessage()); back(); }
    }

    // ---------------------------------------------------------------- deliverables
    public function deliverables(): void
    {
        $t = require_tenant('deliverables.view');
        $sql = 'SELECT d.*, b.reference, b.start_at, c.name customer_name, s.name assignee FROM deliverables d JOIN bookings b ON b.id=d.booking_id
                LEFT JOIN customers c ON c.id=b.customer_id LEFT JOIN staff s ON s.id=d.assigned_to WHERE d.tenant_id=?';
        $p = [$t['id']];
        if ($own = own_staff_id()) { $sql .= ' AND d.assigned_to=?'; $p[] = $own; }
        $st = (string) input('status', 'open');
        if ($st === 'open') $sql .= ' AND d.status<>"delivered"'; elseif ($st !== 'all') { $sql .= ' AND d.status=?'; $p[] = $st; }
        $sql .= ' ORDER BY (d.due_date IS NULL), d.due_date';
        render('app/photo/deliverables', ['title' => 'Deliverables', 'items' => rows($sql, $p), 'status' => $st,
            'milestones' => rows('SELECT m.*, b.reference FROM job_milestones m JOIN bookings b ON b.id=m.booking_id WHERE m.tenant_id=? AND m.is_done=0 ORDER BY m.due_at LIMIT 50', [$t['id']])]);
    }

    public function deliverableUpdate(string $id): void
    {
        $t = require_tenant('deliverables.update');
        $d = row('SELECT * FROM deliverables WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        if (!$d) abort(404);
        if (($own = own_staff_id()) && (int) $d['assigned_to'] !== $own) abort(403);
        $status = in_array(input('status'), ['pending', 'in_progress', 'ready', 'delivered'], true) ? input('status') : $d['status'];
        $link = input('delivery_link');
        if ($link && !preg_match('#^https?://#i', $link)) $link = null;
        update('deliverables', ['status' => $status, 'delivery_link' => $link ?: $d['delivery_link'], 'notes' => input('notes') ?? $d['notes'],
            'delivered_at' => $status === 'delivered' ? ($d['delivered_at'] ?: now_utc()) : null], 'id=?', [$d['id']]);
        audit('deliverable.updated', 'deliverable', (int) $d['id'], ['status' => $status]);
        // All deliverables delivered -> move job to the "delivered" status if the workflow has one
        if ($status === 'delivered' && !val('SELECT COUNT(*) FROM deliverables WHERE booking_id=? AND status<>"delivered"', [$d['booking_id']])) {
            $b = BookingService::get((int) $t['id'], (int) $d['booking_id']);
            if ($b && BookingService::statusDef($t, 'delivered') && in_array('delivered', BookingService::allowedTransitions($t, $b['status']), true)) {
                try { BookingService::changeStatus($t, $b, 'delivered', 'user', (int) current_user()['id'], 'All deliverables delivered'); } catch (DomainException) {}
            }
        }
        flash('success', 'Deliverable updated.');
        back();
    }

    public function milestoneToggle(string $id): void
    {
        $t = require_tenant('bookings.edit');
        $m = row('SELECT * FROM job_milestones WHERE id=? AND tenant_id=?', [(int) $id, $t['id']]);
        if (!$m) abort(404);
        update('job_milestones', ['is_done' => $m['is_done'] ? 0 : 1], 'id=?', [$m['id']]);
        back();
    }
}
