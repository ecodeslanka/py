<?php
// Old registration link - now uses the redesigned registration page.
$qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: student_register.php' . $qs, true, 302);
exit;
