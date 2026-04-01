<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}
$id = intval($_GET['id']);

// Lấy thông tin tên miền ban đầu
$stmt = $conn->prepare("SELECT * FROM domains WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$domain = $result->fetch_assoc();

if (!$domain) {
  header("Location: index.php");
  exit();
}

// Lấy danh sách khách hàng
$stmt = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt->execute();
$customers = $stmt->get_result();

// Xử lý khi submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $domain_name = trim($_POST['domain_name']);
  $provider = trim($_POST['provider']);
  $register = $_POST['register_date'];
  $expiry = $_POST['expiry_date'];
  $status = $_POST['status'];
  $customer_id = intval($_POST['customer_id']);
  $updated_by = $_SESSION['user']['id'];
  $error = '';

  if ($domain_name === '' || $customer_id === 0) {
    $error = "Vui lòng điền đầy đủ thông tin.";
  } else {
    // So sánh dữ liệu cũ và mới
    $changes = [];
    if ($domain_name != $domain['domain_name']) $changes[] = "Tên miền: '{$domain['domain_name']}' → '$domain_name'";
    if ($provider != $domain['provider']) $changes[] = "Nhà cung cấp: '{$domain['provider']}' → '$provider'";
    if ($register != $domain['register_date']) $changes[] = "Ngày đăng ký: {$domain['register_date']} → $register";
    if ($expiry != $domain['expiry_date']) $changes[] = "Ngày hết hạn: {$domain['expiry_date']} → $expiry";
    if ($status != $domain['status']) $changes[] = "Trạng thái: {$domain['status']} → $status";
    if ($customer_id != $domain['customer_id']) {
      // Lấy tên khách hàng cũ và mới
      $old_cus_stmt = $conn->prepare("SELECT name FROM customers WHERE id = ?");
      $old_cus_stmt->bind_param("i", $domain['customer_id']);
      $old_cus_stmt->execute();
      $old_name = $old_cus_stmt->get_result()->fetch_assoc()['name'] ?? 'Không rõ';

      $new_cus_stmt = $conn->prepare("SELECT name FROM customers WHERE id = ?");
      $new_cus_stmt->bind_param("i", $customer_id);
      $new_cus_stmt->execute();
      $new_name = $new_cus_stmt->get_result()->fetch_assoc()['name'] ?? 'Không rõ';

      $changes[] = "Khách hàng: $old_name (ID: {$domain['customer_id']}) → $new_name (ID: $customer_id)";
    }

    // Cập nhật nếu có thay đổi
    $stmt = $conn->prepare("UPDATE domains SET domain_name = ?, registrar = ?, register_date = ?, expiry_date = ?, status = ?, customer_id = ?, updated_by = ? WHERE id = ?");
    $stmt->bind_param("ssssssii", $domain_name, $provider, $register, $expiry, $status, $customer_id, $updated_by, $id);

    if ($stmt->execute()) {
      // Ghi log nếu có thay đổi
      if (!empty($changes)) {
        $description = "ID: $id - " . implode(" | ", $changes);
        $action = "Cập nhật tên miền";
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
        $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $log_stmt->bind_param("isss", $updated_by, $action, $description, $ip);
        $log_stmt->execute();
      }

      header("Location: index.php");
      exit();
    } else {
      $error = "Lỗi khi cập nhật.";
    }
  }
}
?>

<div class="container mt-4">
  <h4>Sửa tên miền</h4>
  <?php if (isset($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Tên miền *</label>
      <input type="text" name="domain_name" class="form-control" value="<?= htmlspecialchars($domain['domain_name']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Nhà cung cấp</label>
      <input type="text" name="provider" class="form-control" value="<?= htmlspecialchars($domain['provider']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày đăng ký</label>
      <input type="date" name="register_date" class="form-control" value="<?= htmlspecialchars($domain['register_date']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày hết hạn</label>
      <input type="date" name="expiry_date" class="form-control" value="<?= htmlspecialchars($domain['expiry_date']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Trạng thái</label>
      <select name="status" class="form-select">
        <option value="active" <?= $domain['status'] == 'active' ? 'selected' : '' ?>>Hoạt động</option>
        <option value="expired" <?= $domain['status'] == 'expired' ? 'selected' : '' ?>>Hết hạn</option>
        <option value="pending" <?= $domain['status'] == 'pending' ? 'selected' : '' ?>>Chờ kích hoạt</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Khách hàng *</label>
      <select name="customer_id" class="form-select" required>
        <?php while ($row = $customers->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>" <?= $row['id'] == $domain['customer_id'] ? 'selected' : '' ?>><?= htmlspecialchars($row['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <button class="btn btn-primary">Cập nhật</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
