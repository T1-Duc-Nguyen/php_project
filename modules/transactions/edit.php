<?php
// File: modules/transactions/edit.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/log_helper.php';
require_once '../../templates/header.php';

// Phân quyền: chỉ các vai trò được sửa
if (!in_array($_SESSION['user']['role_name'], ['admin', 'technician', 'sales'])) {
  echo "<script>alert('Bạn không có quyền truy cập trang này.'); window.location='index.php';</script>";
  exit();
}

// Kiểm tra ID hợp lệ
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}
$id = intval($_GET['id']);

// Lấy dữ liệu giao dịch gốc
$stmt = $conn->prepare("SELECT * FROM transactions WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$transaction = $result->fetch_assoc();

if (!$transaction) {
  header("Location: index.php");
  exit();
}

// Hàm lấy tên khách hàng
function get_customer_name($conn, $id) {
  $stmt = $conn->prepare("SELECT name FROM customers WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $stmt->bind_result($name);
  $stmt->fetch();
  $stmt->close();
  return $name ?? '---';
}

// Hàm lấy tên dịch vụ
function get_service_name($conn, $id) {
  if (!$id) return '---';
  $stmt = $conn->prepare("SELECT name FROM services WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  $stmt->bind_result($name);
  $stmt->fetch();
  $stmt->close();
  return $name ?? '---';
}

// Lấy danh sách khách hàng
$stmt1 = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt1->execute();
$customers = $stmt1->get_result();

// Lấy danh sách dịch vụ
$stmt2 = $conn->prepare("SELECT id, name FROM services ORDER BY name");
$stmt2->execute();
$services = $stmt2->get_result();

// Xử lý cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $customer_id = intval($_POST['customer_id']);
  $service_id = intval($_POST['service_id']);
  $transaction_date = $_POST['date'];
  $amount = floatval($_POST['amount']);
  $payment_method = trim($_POST['payment_method']);
  $note = trim($_POST['notes']);

  if ($customer_id === 0 || $amount <= 0) {
    $error = "Vui lòng nhập đầy đủ và chính xác thông tin.";
  } else {
    // Ghi nhận thay đổi để log
    $changes = [];
    $old_cus_name = get_customer_name($conn, $transaction['customer_id']);
    $new_cus_name = get_customer_name($conn, $customer_id);
    $old_srv_name = get_service_name($conn, $transaction['service_id']);
    $new_srv_name = get_service_name($conn, $service_id);

    if ($customer_id != $transaction['customer_id']) $changes[] = "Khách hàng: $old_cus_name → $new_cus_name";
    if ($service_id != $transaction['service_id']) $changes[] = "Dịch vụ: $old_srv_name → $new_srv_name";
    if ($transaction_date != date('Y-m-d', strtotime($transaction['transaction_date']))) $changes[] = "Ngày: {$transaction['transaction_date']} → $transaction_date";
    if ($amount != $transaction['amount']) $changes[] = "Số tiền: {$transaction['amount']} → $amount";
    if ($payment_method != $transaction['payment_method']) $changes[] = "Phương thức: {$transaction['payment_method']} → $payment_method";
    if ($note != $transaction['note']) $changes[] = "Ghi chú: {$transaction['note']} → $note";

    $stmt = $conn->prepare("UPDATE transactions SET customer_id=?, service_id=?, transaction_date=?, amount=?, payment_method=?, note=? WHERE id=?");
    $stmt->bind_param("iisdssi", $customer_id, $service_id, $transaction_date, $amount, $payment_method, $note, $id);

    if ($stmt->execute()) {
      if (!empty($changes)) {
        $desc = "Cập nhật giao dịch ID $id:\n- " . implode("\n- ", $changes);
        log_action($conn, 'Cập nhật giao dịch', $desc);
      }
      header("Location: index.php");
      exit();
    } else {
      $error = "Lỗi khi cập nhật giao dịch.";
    }
  }
}
?>

<div class="container mt-4">
  <h4>Sửa Giao dịch</h4>
  <?php if (isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Khách hàng *</label>
      <select name="customer_id" class="form-select" required>
        <?php while ($row = $customers->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>" <?= $row['id'] == $transaction['customer_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($row['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Dịch vụ</label>
      <select name="service_id" class="form-select">
        <option value="">-- Không chọn --</option>
        <?php while ($row = $services->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>" <?= $row['id'] == $transaction['service_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($row['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày giao dịch</label>
      <input type="date" name="date" class="form-control" value="<?= date('Y-m-d', strtotime($transaction['transaction_date'])) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Số tiền *</label>
      <input type="number" step="0.01" name="amount" class="form-control" value="<?= $transaction['amount'] ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Phương thức thanh toán</label>
      <input type="text" name="payment_method" class="form-control" value="<?= htmlspecialchars($transaction['payment_method']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ghi chú</label>
      <textarea name="notes" class="form-control"><?= htmlspecialchars($transaction['note']) ?></textarea>
    </div>
    <button class="btn btn-primary">Cập nhật</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
