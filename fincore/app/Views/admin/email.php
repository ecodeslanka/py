<div class="fc-page-head"><h1>Email (SMTP)</h1><span class="fc-sub">Outgoing email for password resets, update notices, invoices and company notifications</span></div>
<div class="row g-3">
 <div class="col-lg-7"><form method="post" class="card"><?= csrf_field() ?><div class="card-header">Platform SMTP server</div><div class="card-body row g-2">
  <?php include __DIR__ . '/_smtp_fields.php'; ?>
  <div class="col-12 small text-muted">Companies use this server by default (with their own sender name if they set one) or can configure their own SMTP server in Company settings → Email. Gmail/Google Workspace: smtp.gmail.com, 587 STARTTLS and an app password.</div>
  <div class="col-12"><button class="btn btn-primary">Save</button></div>
 </div></form></div>
 <div class="col-lg-5">
  <div class="card mb-3"><div class="card-header">Send a test email</div><div class="card-body"><form method="post" class="d-flex gap-2"><?= csrf_field() ?><input type="hidden" name="do" value="test"><input class="form-control" type="email" name="test_email" placeholder="you@example.com" required><button class="btn btn-outline-primary">Send</button></form></div></div>
 </div>
</div>
<div class="card mt-3"><div class="card-header">Recent emails</div><div class="table-wrap"><table class="table table-sm mb-0"><thead><tr><th>Time</th><th>Company</th><th>To</th><th>Subject</th><th>Event</th><th>Status</th></tr></thead><tbody>
<?php foreach ($logs as $l): ?><tr><td class="small"><?= e($l['created_at']) ?></td><td class="small"><?= e($l['tenant_name'] ?: 'Platform') ?></td><td class="small"><?= e($l['to_email']) ?></td><td class="small"><?= e($l['subject']) ?></td><td class="small"><?= e($l['event']) ?></td><td><?= status_badge($l['status']) ?><?php if ($l['error']): ?><div class="small text-danger"><?= e($l['error']) ?></div><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$logs): ?><tr><td colspan="6" class="text-muted">No emails yet.</td></tr><?php endif; ?></tbody></table></div></div>
