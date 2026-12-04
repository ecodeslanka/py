<?php
if (current_user()) audit('logout', 'user', current_user()['id'], current_user()['name'] . ' logged out');
$_SESSION = [];
session_destroy();
session_start();
flash('You have been logged out.', 'info');
redirect('login');
