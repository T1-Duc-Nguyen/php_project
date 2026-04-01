<?php
// File: modules/hostings/delete.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
session_start();

// Chỉ admin mới được phép xóa
if (!isset($_SESSION['user']) || $_SESSION['user']['role_name'] !== 'admin') {
  header("Location: index.php");
  exit();
}

// Kiểm tra ID hợp lệ
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}

$id = intval($_GET['id']);

// Lấy thông tin hosting và khách hàng
$stmt = $conn->prepare("SELECT h.hosting_name, c.name AS customer_name 
                        FROM hostings h 
                        JOIN customers c ON h.customer_id = c.id 
                        WHERE h.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$hosting = $result->fetch_assoc();

if (!$hosting) {
  echo "<script>alert('Hosting không tồn tại!'); window.location='index.php';</script>";
  exit();
}

// Thực hiện xóa
try {
  $stmt = $conn->prepare("DELETE FROM hostings WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();

  // Ghi log
  $user_id = $_SESSION['user']['id'];
  $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';

  $action = "Xóa hosting";
  $description = sprintf(
    "✅ Đã xóa hosting ID=%d - %s (Khách hàng: %s)",
    $id,
    $hosting['hosting_name'],
    $hosting['customer_name']
  );

  $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
  $log_stmt->bind_param("isss", $user_id, $action, $description, $ip);
  $log_stmt->execute();

  header("Location: index.php");
  exit();
} catch (mysqli_sql_exception $e) {
  echo "<script>alert('Không thể xóa. Có thể hosting đang liên kết dữ liệu khác.'); window.location='index.php';</script>";
  exit();
}
