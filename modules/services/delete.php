<?php
// File: modules/services/delete.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/log_helper.php'; // 🟩 Thêm hàm ghi log

// Chỉ admin mới được phép xóa
if ($_SESSION['user']['role_name'] !== 'admin') {
  header("Location: index.php");
  exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}
$id = intval($_GET['id']);

// Lấy thông tin dịch vụ để ghi log trước khi xóa
$stmt = $conn->prepare("SELECT name FROM services WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$service = $result->fetch_assoc();

if ($service) {
  $serviceName = $service['name'];
  
  // Xóa dịch vụ
  $stmt = $conn->prepare("DELETE FROM services WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();

  // 🟩 Ghi log hành động xóa
  log_action($conn, 'Xóa dịch vụ', "✅ Đã xóa dịch vụ ID=$id - $serviceName");
}

header("Location: index.php");
exit();
