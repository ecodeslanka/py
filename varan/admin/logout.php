<?php
require_once __DIR__ . '/../functions.php';
$_SESSION = [];
session_unset();
session_destroy();
redirect('admin/login');
