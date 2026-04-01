<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

$error = $success = '';

// Lấy danh sách khách hàng để hiển thị dropdown
$stmt = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt->execute();
$customers = $stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $domain = trim($_POST['domain_name']);
  $provider = trim($_POST['provider']);
  $register = $_POST['register_date'];
  $expiry = $_POST['expiry_date'];
  $status = $_POST['status'];
  $customer_id = intval($_POST['customer_id']);
  $created_by = $_SESSION['user']['id'];

  if ($domain === '' || $customer_id === 0) {
    $error = "Vui lòng điền đầy đủ tên miền và chọn khách hàng.";
  } else {
    // Kiểm tra trùng tên miền
    $check = $conn->prepare("SELECT id FROM domains WHERE domain_name = ?");
    $check->bind_param("s", $domain);
    $check->execute();
    $check->store_result();
    
    if ($check->num_rows > 0) {
      $error = "Tên miền đã tồn tại.";
    } else {
      // Thêm mới tên miền
      $stmt = $conn->prepare("INSERT INTO domains (domain_name, registrar, register_date, expiry_date, status, customer_id, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
      $stmt->bind_param("ssssssi", $domain, $provider, $register, $expiry, $status, $customer_id, $created_by);
      
      if ($stmt->execute()) {
        $new_id = $stmt->insert_id;
        $success = "Thêm tên miền thành công.";

        // 🔒 Ghi log chi tiết
        $cus_stmt = $conn->prepare("SELECT name FROM customers WHERE id = ?");
        $cus_stmt->bind_param("i", $customer_id);
        $cus_stmt->execute();
        $cus_res = $cus_stmt->get_result();
        $cus_data = $cus_res->fetch_assoc();
        $customer_name = $cus_data['name'] ?? 'Không rõ';

        $action = "Thêm tên miền";
        $description = "ID: $new_id - Tên miền: $domain - Trạng thái: $status - Hết hạn: $expiry - Khách hàng: $customer_name (ID: $customer_id)";
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';

        $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $log_stmt->bind_param("isss", $created_by, $action, $description, $ip);
        $log_stmt->execute();
      } else {
        $error = "Lỗi khi thêm tên miền.";
      }
    }
  }
}
?>

<div class="container mt-4">
  <h4>Thêm tên miền</h4>
  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Tên miền *</label>
      <input type="text" name="domain_name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Nhà cung cấp</label>
      <input type="text" name="provider" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày đăng ký</label>
      <input type="date" name="register_date" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày hết hạn</label>
      <input type="date" name="expiry_date" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Trạng thái</label>
      <select name="status" class="form-select">
        <option value="active">Hoạt động</option>
        <option value="expired">Hết hạn</option>
        <option value="pending">Chờ kích hoạt</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Khách hàng *</label>
      <select name="customer_id" class="form-select" required>
        <option value="">-- Chọn khách hàng --</option>
        <?php while ($row = $customers->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <button class="btn btn-primary">Lưu</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
