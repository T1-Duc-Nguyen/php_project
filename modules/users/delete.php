<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

if (!is_admin()) {
    echo "<script>alert('Bạn không có quyền xóa.'); window.location='index.php';</script>";
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);

// Không cho xóa chính mình
if ($id == $_SESSION['user']['id']) {
    echo "<script>alert('Bạn không thể tự xóa chính mình.'); window.location='index.php';</script>";
    exit();
}

// Kiểm tra user tồn tại và không phải admin chính
$stmt = $conn->prepare("SELECT username, role_id FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo "<script>alert('Tài khoản không tồn tại.'); window.location='index.php';</script>";
    exit();
}

if ($user['username'] === 'admin' || $user['role_id'] == 1) {
    echo "<script>alert('Không thể xóa tài khoản admin chính.'); window.location='index.php';</script>";
    exit();
}

// ✅ Kiểm tra xem user còn liên kết với bảng customers không
$check = $conn->prepare("SELECT COUNT(*) FROM customers WHERE created_by = ?");
$check->bind_param("i", $id);
$check->execute();
$check->bind_result($count);
$check->fetch();
$check->close();

if ($count > 0) {
    echo "<script>alert('❌ Không thể xóa: Tài khoản này đang liên kết với bảng khách hàng (customers).'); window.location='index.php';</script>";
    exit();
}

// ✅ Nếu không có liên kết → thực hiện xóa
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

// ✅ Ghi log (nếu cần)
$log_stmt = $conn->prepare("
    INSERT INTO logs (user_id, ip_address, action, description) 
    VALUES (?, ?, ?, ?)
");
$log_user_id = $_SESSION['user']['id'];
$ip_address = $_SERVER['REMOTE_ADDR'];
$log_action = "Xóa tài khoản";
$log_description = "Đã xóa user '{$user['username']}' (ID: $id)";
$log_stmt->bind_param("isss", $log_user_id, $ip_address, $log_action, $log_description);
$log_stmt->execute();

echo "<script>alert('✅ Đã xóa tài khoản thành công.'); window.location='index.php';</script>";
exit();
