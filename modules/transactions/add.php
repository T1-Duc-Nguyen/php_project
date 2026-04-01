<?php
// File: modules/transactions/add.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/log_helper.php'; // ✅ Gọi hàm ghi log
require_once '../../templates/header.php';

// Phân quyền: chỉ admin, technician, sales được thêm
if (!in_array($_SESSION['user']['role_name'], ['admin', 'technician', 'sales'])) {
  echo "<script>alert('Bạn không có quyền truy cập trang này.'); window.location='index.php';</script>";
  exit();
}

$error = $success = '';

// Lấy danh sách khách hàng
$stmt1 = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt1->execute();
$customers = $stmt1->get_result();

// Lấy danh sách dịch vụ
$stmt2 = $conn->prepare("SELECT id, name FROM services ORDER BY name");
$stmt2->execute();
$services = $stmt2->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $customer_id = intval($_POST['customer_id']);
  $service_id = intval($_POST['service_id']);
  $transaction_date = date('Y-m-d H:i:s', strtotime($_POST['date']));
  $amount = floatval($_POST['amount']);
  $payment_method = trim($_POST['payment_method']);
  $notes = trim($_POST['notes']);
  $created_by = $_SESSION['user']['id'];

  if ($customer_id === 0 || $amount <= 0) {
    $error = "Vui lòng nhập đầy đủ và chính xác thông tin.";
  } else {
    $stmt = $conn->prepare("
      INSERT INTO transactions 
        (customer_id, service_id, transaction_date, amount, payment_method, note, created_by)
      VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("iisdssi", $customer_id, $service_id, $transaction_date, $amount, $payment_method, $notes, $created_by);
    if ($stmt->execute()) {
      // ✅ Ghi log
      $desc = "Thêm giao dịch cho khách hàng ID $customer_id, dịch vụ ID $service_id, số tiền $amount";
      log_action($conn, 'Thêm giao dịch', $desc);

      $success = "Thêm giao dịch thành công.";
    } else {
      $error = "Lỗi khi thêm giao dịch: " . $conn->error;
    }
  }
}
?>

<div class="container mt-4">
  <h4>Thêm Giao dịch</h4>
  <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Khách hàng *</label>
      <select name="customer_id" class="form-select" required>
        <option value="">-- Chọn khách hàng --</option>
        <?php while ($row = $customers->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Dịch vụ</label>
      <select name="service_id" class="form-select">
        <option value="">-- Chọn dịch vụ (nếu có) --</option>
        <?php while ($row = $services->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày giao dịch</label>
      <input type="datetime-local" name="date" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Số tiền *</label>
      <input type="number" step="0.01" name="amount" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Phương thức thanh toán</label>
      <input type="text" name="payment_method" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Ghi chú</label>
      <textarea name="notes" class="form-control"></textarea>
    </div>
    <button class="btn btn-primary">Lưu</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
