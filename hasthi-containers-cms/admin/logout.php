<?php
$PUBLIC_ADMIN_PAGE = true;
require __DIR__ . '/inc/bootstrap.php';
$_SESSION = [];
session_destroy();
go('login.php');
