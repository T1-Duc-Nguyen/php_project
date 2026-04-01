<?php
// File: modules/transactions/delete.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/log_helper.php'; // ✅ Thêm log

if (!is_admin()) {
  echo "<script>alert('Bạn không có quyền xóa.'); window.location='index.php';</script>";
  exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}

$id = intval($_GET['id']);

// Lấy thông tin giao dịch trước khi xóa để log
$stmt = $conn->prepare("
  SELECT t.id, c.name AS customer_name, s.name AS service_name, t.amount, t.transaction_date
  FROM transactions t
  LEFT JOIN customers c ON t.customer_id = c.id
  LEFT JOIN services s ON t.service_id = s.id
  WHERE t.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();

if (!$transaction) {
  header("Location: index.php");
  exit();
}

// Tiến hành xóa
$stmt = $conn->prepare("DELETE FROM transactions WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

// Ghi log
$desc = "✅ Đã xóa giao dịch ID {$id}: Khách hàng: {$transaction['customer_name']}, Dịch vụ: {$transaction['service_name']}, Số tiền: {$transaction['amount']}, Ngày: {$transaction['transaction_date']}";
log_action($conn, 'Xóa giao dịch', $desc);

header("Location: index.php");
exit();
