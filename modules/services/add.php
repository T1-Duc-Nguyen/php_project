<?php
// File: modules/services/add.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/log_helper.php';
require_once '../../templates/header.php';

// Phân quyền: chỉ admin và technician được phép thêm
if (!in_array($_SESSION['user']['role_name'], ['admin', 'technician'])) {
  echo "<script>alert('Bạn không có quyền truy cập trang này.'); window.location='index.php';</script>";
  exit();
}

$error = $success = '';

// Lấy danh sách khách hàng
$stmt = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt->execute();
$customers = $stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);
  $description = trim($_POST['description']);
  $price = $_POST['price'] !== '' ? floatval($_POST['price']) : null;
  $customer_id = intval($_POST['customer_id']);
  $start_date = $_POST['start_date'] !== '' ? $_POST['start_date'] : null;
  $expiry_date = $_POST['expiry_date'] !== '' ? $_POST['expiry_date'] : null;
  $status = $_POST['status'];
  $notes = trim($_POST['notes']);
  $created_by = $_SESSION['user']['id'];

  if ($name === '' || $customer_id === 0) {
    $error = "Vui lòng nhập đầy đủ thông tin bắt buộc.";
  } else {
    $stmt = $conn->prepare("
      INSERT INTO services 
        (name, description, price, customer_id, start_date, expiry_date, status, notes, created_by) 
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param(
      "ssdsssssi",
      $name,
      $description,
      $price,
      $customer_id,
      $start_date,
      $expiry_date,
      $status,
      $notes,
      $created_by
    );

    if ($stmt->execute()) {
      $success = "Thêm dịch vụ thành công.";
      log_action($conn, 'Thêm dịch vụ', "Thêm dịch vụ: $name - Giá tiền : $price (Khách hàng ID=$customer_id)");
    } else {
      $error = "Lỗi khi thêm dịch vụ: " . $conn->error;
    }
  }
}
?>

<div class="container mt-4">
  <h4>Thêm Dịch vụ</h4>
  <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Tên dịch vụ *</label>
      <input type="text" name="name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Mô tả</label>
      <textarea name="description" class="form-control"></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Giá (VNĐ)</label>
      <input type="number" name="price" class="form-control" step="0.01" min="0">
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
    <div class="mb-3">
      <label class="form-label">Ngày bắt đầu</label>
      <input type="date" name="start_date" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày hết hạn</label>
      <input type="date" name="expiry_date" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Trạng thái</label>
      <select name="status" class="form-select">
        <option value="active">Hoạt động</option>
        <option value="suspended">Tạm ngưng</option>
        <option value="expired">Hết hạn</option>
      </select>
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
