<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

// Kiểm tra đăng nhập
if (!is_logged_in()) {
  header('Location: ../../login.php');
  exit();
}

// Chỉ cho phép: admin (1), technician (2), sales (3)
$allowed_roles = [1, 2, 3];
if (!in_array($_SESSION['user']['role_id'], $allowed_roles)) {
  echo "<script>alert('Bạn không có quyền truy cập chức năng này.'); window.location='index.php';</script>";
  exit();
}

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);
  $email = trim($_POST['email']);
  $phone = trim($_POST['phone']);
  $company = trim($_POST['company_name']);
  $address = trim($_POST['address']);

  if ($name === '' || $email === '' || $phone === '') {
    $error = "Vui lòng điền đầy đủ thông tin bắt buộc.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = "Email không hợp lệ.";
  } else {
    $stmt = $conn->prepare("SELECT id FROM customers WHERE email = ? OR phone = ? LIMIT 1");
    $stmt->bind_param("ss", $email, $phone);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
      $error = "Khách hàng với email hoặc số điện thoại đã tồn tại.";
    } else {
      $created_by = $_SESSION['user']['id'];
      $stmt = $conn->prepare("INSERT INTO customers (name, email, phone, company_name, address, created_by) VALUES (?, ?, ?, ?, ?, ?)");
      $stmt->bind_param("sssssi", $name, $email, $phone, $company, $address, $created_by);

      if ($stmt->execute()) {
      $new_customer_id = $stmt->insert_id; // Lấy ID mới
      $success = "Thêm khách hàng thành công.";

      // Ghi log
      $action = "Thêm khách hàng";
      $description = "ID: $new_customer_id - Tên: $name - Email: $email - SĐT: $phone";
      $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
      $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
      $log_stmt->bind_param("isss", $created_by, $action, $description, $ip);
      $log_stmt->execute();
    } else {
      $error = "Lỗi khi thêm khách hàng.";
    }

    }
  }
}
?>

<div class="container mt-4">
  <h4>Thêm khách hàng</h4>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <form method="post">
    <div class="mb-3">
      <label class="form-label">Họ tên *</label>
      <input type="text" name="name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Email *</label>
      <input type="email" name="email" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Số điện thoại *</label>
      <input type="text" name="phone" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Tên công ty</label>
      <input type="text" name="company_name" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Địa chỉ</label>
      <textarea name="address" class="form-control"></textarea>
    </div>
    <button class="btn btn-primary">Lưu</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
