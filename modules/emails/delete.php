<?php
// File: modules/emails/delete.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

session_start();

// 1. Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role_name'] !== 'admin') {
  header("Location: index.php");
  exit();
}

// 2. Kiểm tra tham số ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}

$id = intval($_GET['id']);

// 3. Lấy thông tin email và khách hàng để log trước khi xóa
$stmt = $conn->prepare("
  SELECT e.email_address, c.name AS customer_name, c.email AS customer_email
  FROM emails e
  JOIN customers c ON e.customer_id = c.id
  WHERE e.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
  echo "<script>alert('Email không tồn tại!'); window.location='index.php';</script>";
  exit();
}

$email_address = $data['email_address'];
$customer_name = $data['customer_name'] ?? 'Không rõ';
$customer_email = $data['customer_email'] ?? 'N/A';

// 4. Tiến hành xóa
try {
  $stmt = $conn->prepare("DELETE FROM emails WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();

  // 5. Ghi log
  $user_id = $_SESSION['user']['id'];
  $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
  $action = "Xóa email";
  $description = "✅ Đã xóa email ID=$id - $email_address (Khách hàng: $customer_name - $customer_email)";

  $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
  $log_stmt->bind_param("isss", $user_id, $action, $description, $ip);
  $log_stmt->execute();

  header("Location: index.php");
  exit();
} catch (mysqli_sql_exception $e) {
  echo "<script>alert('Không thể xóa. Có thể email đang liên kết dữ liệu khác.'); window.location='index.php';</script>";
  exit();
}
