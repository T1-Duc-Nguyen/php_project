<?php
// File: modules/websites/delete.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

session_start();

// Chỉ admin mới được phép xóa
if (!isset($_SESSION['user']) || $_SESSION['user']['role_name'] !== 'admin') {
  echo "<script>alert('Bạn không có quyền truy cập trang này.'); window.location='index.php';</script>";
  exit();
}

// Kiểm tra ID hợp lệ
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}

$id = intval($_GET['id']);

// Lấy thông tin website để log
$stmt = $conn->prepare("SELECT website_url FROM websites WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$website = $result->fetch_assoc();

if (!$website) {
  echo "<script>alert('Website không tồn tại.'); window.location='index.php';</script>";
  exit();
}

// Tiến hành xóa
try {
  $stmt = $conn->prepare("DELETE FROM websites WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();

  // ✅ Ghi log
  $user_id = $_SESSION['user']['id'];
  $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
  $action = "Xóa website";
  $desc = "✅ Đã xóa website ID=$id - " . $website['website_url'];

  $logStmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
  $logStmt->bind_param("isss", $user_id, $action, $desc, $ip);
  $logStmt->execute();

  header("Location: index.php");
  exit();
} catch (mysqli_sql_exception $e) {
  echo "<script>alert('Không thể xóa. Có thể website đang liên kết dữ liệu khác.'); window.location='index.php';</script>";
  exit();
}
