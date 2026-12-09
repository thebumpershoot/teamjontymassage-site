<?php
require __DIR__ . '/_init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/admin/');
csrf_check();
admin_logout();
redirect('/admin/login.php');
