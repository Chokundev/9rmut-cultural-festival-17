<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = current_admin();
if ($admin) {
    log_activity($admin['id'], $admin['email'], 'logout', 'admin', $admin['id'], 'ออกจากระบบหลังบ้าน');
}
ensure_session();
$_SESSION = [];
session_destroy();
header('Location: ' . base_url('admin/login.php'));
exit;
