<?php
require __DIR__ . '/../_boot.php';
require APP_DIR . '/lib/admin.php';
admin_logout();
header('Location: login.php');
