<div class="page-head"><h1>New support ticket</h1><a class="btn" href="<?= url('/app/support') ?>">Back</a></div>
<form method="post" class="card"><?= csrf_field() ?>
  <label>Subject<input name="subject" value="<?= e(old('subject')) ?>" required></label>
  <label>Priority<select name="priority"><option value="normal">Normal</option><option value="low">Low</option><option value="high">High</option><option value="urgent">Urgent – bookings are blocked</option></select></label>
  <label>How can we help?<textarea name="body" rows="6" required><?= e(old('body')) ?></textarea></label>
  <button class="btn btn-primary">Send</button></form>
