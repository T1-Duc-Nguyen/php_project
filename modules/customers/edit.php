<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

if (!is_logged_in()) {
  header('Location: ../../login.php');
  exit();
}

$allowed_roles = [1, 2, 3];
if (!in_array($_SESSION['user']['role_id'], $allowed_roles)) {
  echo "<script>alert('Bạn không có quyền truy cập chức năng này.'); window.location='index.php';</script>";
  exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}

$id = intval($_GET['id']);
$error = $success = '';

// Lấy thông tin cũ của khách hàng
$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$old_data = $result->fetch_assoc();

if (!$old_data) {
  header("Location: index.php");
  exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);
  $email = trim($_POST['email']);
  $phone = trim($_POST['phone']);
  $company = trim($_POST['company_name']);
  $address = trim($_POST['address']);

  if ($name === '' || $email === '' || $phone === '') {
    $error = "Vui lòng điền đầy đủ thông tin.";
  } else {
    $updated_by = $_SESSION['user']['id'];
    $stmt = $conn->prepare("UPDATE customers SET name=?, email=?, phone=?, company_name=?, address=?, updated_by=? WHERE id=?");
    $stmt->bind_param("sssssii", $name, $email, $phone, $company, $address, $updated_by, $id);

    if ($stmt->execute()) {
      // So sánh và tạo mô tả log
      $changes = [];
      if ($old_data['name'] !== $name)
        $changes[] = "Tên: '{$old_data['name']}' → '$name'";
      if ($old_data['email'] !== $email)
        $changes[] = "Email: '{$old_data['email']}' → '$email'";
      if ($old_data['phone'] !== $phone)
        $changes[] = "SĐT: '{$old_data['phone']}' → '$phone'";
      if ($old_data['company_name'] !== $company)
        $changes[] = "Công ty: '{$old_data['company_name']}' → '$company'";
      if ($old_data['address'] !== $address)
        $changes[] = "Địa chỉ: '{$old_data['address']}' → '$address'";

      if (!empty($changes)) {
        $action = "Cập nhật khách hàng";
        $description = "ID $id - " . implode("; ", $changes);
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
  <h4>Sửa khách hàng</h4>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Họ tên *</label>
      <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($old_data['name']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Email *</label>
      <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($old_data['email']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Số điện thoại *</label>
      <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($old_data['phone']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Tên công ty</label>
      <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($old_data['company_name']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Địa chỉ</label>
      <textarea name="address" class="form-control"><?= htmlspecialchars($old_data['address']) ?></textarea>
    </div>
    <button class="btn btn-primary">Cập nhật</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
