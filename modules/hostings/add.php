<?php
// File: modules/hostings/add.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

$error = $success = '';

// Lấy danh sách khách hàng
$stmt = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt->execute();
$customers = $stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['hosting_name']);
  $disk = intval($_POST['disk_space']);
  $bandwidth = intval($_POST['bandwidth']);
  $register = $_POST['register_date'];
  $expiry = $_POST['expiry_date'];
  $status = $_POST['status'];
  $customer_id = intval($_POST['customer_id']);
  $created_by = $_SESSION['user']['id'];

  if ($name === '' || $customer_id === 0) {
    $error = "Vui lòng nhập đầy đủ thông tin bắt buộc.";
  } else {
    // Lấy tên khách hàng để ghi log
    $cus_stmt = $conn->prepare("SELECT name FROM customers WHERE id = ?");
    $cus_stmt->bind_param("i", $customer_id);
    $cus_stmt->execute();
    $cus_res = $cus_stmt->get_result();
    $cus = $cus_res->fetch_assoc();
    $customer_name = $cus ? $cus['name'] : 'Không rõ';

    // Thêm hosting
    $stmt = $conn->prepare("
      INSERT INTO hostings 
      (hosting_name, disk_space, bandwidth, register_date, expiry_date, status, customer_id, created_by) 
      VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("siisssii", $name, $disk, $bandwidth, $register, $expiry, $status, $customer_id, $created_by);
    if ($stmt->execute()) {
      // ✅ Ghi log
      $action = "Thêm hosting";
      $description = sprintf(
        "Hosting: %s - Disk: %dMB - Bandwidth: %dMB - Trạng thái: %s - Hết hạn: %s - Khách hàng: %s (ID: %d)",
        $name,
        $disk,
        $bandwidth,
        $status,
        $expiry,
        $customer_name,
        $customer_id
      );
      $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';

      $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
      $log_stmt->bind_param("isss", $created_by, $action, $description, $ip);
      $log_stmt->execute();

      $success = "Thêm hosting thành công.";
    } else {
      $error = "Lỗi khi thêm hosting.";
    }
  }
}
?>

<div class="container mt-4">
  <h4>Thêm Hosting</h4>
  <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Tên Hosting *</label>
      <input type="text" name="hosting_name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Dung lượng (MB)</label>
      <input type="number" name="disk_space" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Băng thông (MB)</label>
      <input type="number" name="bandwidth" class="form-control">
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
