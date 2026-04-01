<?php
// File: modules/customers/delete.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}
$id = intval($_GET['id']);

// ✅ Chỉ admin mới được phép xóa
if ($_SESSION['user']['role_id'] != 1) {
  echo "<script>alert('Chỉ Admin được phép xóa khách hàng.'); window.location='index.php';</script>";
  exit();
}

// ✅ Lấy thông tin khách hàng để log
$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$customer = $res->fetch_assoc();

if (!$customer) {
  echo "<script>alert('Khách hàng không tồn tại.'); window.location='index.php';</script>";
  exit();
}

$customer_name = $customer['name'];
$customer_email = $customer['email'];
$ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
$admin_id = $_SESSION['user']['id'];

// ✅ Kiểm tra liên kết (domains, emails, hostings, services...)
$tables_to_check = ['domains', 'emails', 'hostings', 'services'];
foreach ($tables_to_check as $tbl) {
  $check_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM $tbl WHERE customer_id = ?");
  $check_stmt->bind_param("i", $id);
  $check_stmt->execute();
  $result = $check_stmt->get_result()->fetch_assoc();

  if ($result['total'] > 0) {
    // ✅ Ghi log thất bại
    $fail_msg = "KH còn dữ liệu liên kết trong bảng $tbl";
    $description = "❌ Không thể xóa khách hàng ID=$id - $customer_name ($customer_email): $fail_msg";
    $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
    $action = "Thử xóa khách hàng thất bại";
    $log_stmt->bind_param("isss", $admin_id, $action, $description, $ip);
    $log_stmt->execute();

    echo "<script>alert('Không thể xóa. Khách hàng còn dữ liệu liên kết trong bảng $tbl.'); window.location='index.php';</script>";
    exit();
  }
}

// ✅ Tiến hành xóa khách hàng
$stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

// ✅ Ghi log thành công
$description = "✅ Đã xóa khách hàng ID=$id - $customer_name ($customer_email)";
$action = "Xóa khách hàng";
$log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
$log_stmt->bind_param("isss", $admin_id, $action, $description, $ip);
$log_stmt->execute();

header("Location: index.php");
exit();
?>
