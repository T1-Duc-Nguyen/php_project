<?php
// File: modules/domains/delete.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}
$id = intval($_GET['id']);

// ✅ Chỉ admin được phép xóa
if ($_SESSION['user']['role_id'] != 1) {
  echo "<script>alert('Chỉ Admin được phép xóa khách hàng.'); window.location='index.php';</script>";
  exit();
}
// ✅ Lấy thông tin tên miền trước khi xóa
$stmt = $conn->prepare("
  SELECT d.*, c.name as customer_name, c.id as customer_id 
  FROM domains d 
  LEFT JOIN customers c ON d.customer_id = c.id 
  WHERE d.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$domain = $result->fetch_assoc();

if (!$domain) {
  header("Location: index.php");
  exit();
}

// ✅ Ghi log chi tiết
$user_id = $_SESSION['user']['id'];
$action = "Xóa tên miền";
$description = "ID: {$domain['id']} - Tên miền: {$domain['domain_name']} - Trạng thái: {$domain['status']} - Hết hạn: {$domain['expiry_date']} - Khách hàng: {$domain['customer_name']} (ID: {$domain['customer_id']})";
$ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

$log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
$log_stmt->bind_param("isss", $user_id, $action, $description, $ip);
$log_stmt->execute();

// ✅ Xóa tên miền
$delete_stmt = $conn->prepare("DELETE FROM domains WHERE id = ?");
$delete_stmt->bind_param("i", $id);
$delete_stmt->execute();

header("Location: index.php");
exit();
