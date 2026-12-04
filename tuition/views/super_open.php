<?php
// Super admin: open (manage) an institute, or exit back to the super admin area.
if (ROUTE === 'super-exit') {
    if (iid()) audit('open', 'institute', iid(), 'Super admin closed institute ' . setting('inst_name'));
    unset($_SESSION['inst_id']);
    set_iid(null);
    redirect('super');
}
$inst = q1('SELECT * FROM institutes WHERE id = ?', [(int)get('id')]);
if (!$inst) { flash('Institute not found.', 'danger'); redirect('super'); }
$_SESSION['inst_id'] = (int)$inst['id'];
audit('open', 'institute', $inst['id'], 'Super admin opened institute ' . $inst['name'] . ' to manage it', [], (int)$inst['id']);
redirect('dashboard');
