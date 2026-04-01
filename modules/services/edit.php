<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../includes/log_helper.php';
require_once '../../templates/header.php';

// Phân quyền: chỉ admin, technician, sales mới được sửa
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

// Lấy dữ liệu dịch vụ
$stmt = $conn->prepare("SELECT * FROM services WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$service = $result->fetch_assoc();

if (!$service) {
  header("Location: index.php");
  exit();
}

// Lấy danh sách khách hàng
$stmt = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt->execute();
$customers = $stmt->get_result();

// Xử lý cập nhật
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);
  $description = trim($_POST['description']);
  $price = floatval($_POST['price']);
  $customer_id = intval($_POST['customer_id']);
  $start_date = $_POST['start_date'];
  $expiry_date = $_POST['expiry_date'];
  $status = $_POST['status'];
  $notes = trim($_POST['notes']);

  if ($name === '' || $customer_id === 0) {
    $error = "Vui lòng nhập đầy đủ thông tin bắt buộc.";
  } else {
    $stmt = $conn->prepare("UPDATE services SET name=?, description=?, price=?, customer_id=?, start_date=?, expiry_date=?, status=?, notes=? WHERE id=?");
    $stmt->bind_param("ssdissssi", $name, $description, $price, $customer_id, $start_date, $expiry_date, $status, $notes, $id);
   // Sau khi $stmt->execute():
  if ($stmt->execute()) {
    // So sánh và tạo log chi tiết
    $changes = [];
    if ($service['name'] !== $name) $changes[] = "Tên: '{$service['name']}' → '$name'";
    if ($service['description'] !== $description) $changes[] = "Mô tả";
    if (floatval($service['price']) !== $price) $changes[] = "Giá: {$service['price']} → $price";
    if ($service['customer_id'] != $customer_id) {
      $oldCustomer = $conn->query("SELECT name FROM customers WHERE id = {$service['customer_id']}")->fetch_assoc()['name'] ?? 'Không rõ';
      $newCustomer = $conn->query("SELECT name FROM customers WHERE id = $customer_id")->fetch_assoc()['name'] ?? 'Không rõ';
      $changes[] = "Khách hàng: '$oldCustomer' → '$newCustomer'";
    }
    if ($service['start_date'] !== $start_date) $changes[] = "Bắt đầu: {$service['start_date']} → $start_date";
    if ($service['expiry_date'] !== $expiry_date) $changes[] = "Hết hạn: {$service['expiry_date']} → $expiry_date";
    if ($service['status'] !== $status) $changes[] = "Trạng thái: {$service['status']} → $status";
    if ($service['notes'] !== $notes) $changes[] = "Ghi chú";

    $desc = "Cập nhật dịch vụ ID=$id - {$service['name']}";
    if (!empty($changes)) {
      $desc .= ". Thay đổi: " . implode("; ", $changes);
    }

    log_action($conn, 'Cập nhật dịch vụ', $desc);
    header("Location: index.php");
    exit();
  }

  }
}
?>

<div class="container mt-4">
  <h4>Sửa Dịch vụ</h4>
  <?php if (isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Tên dịch vụ *</label>
      <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($service['name']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Mô tả</label>
      <textarea name="description" class="form-control"><?= htmlspecialchars($service['description']) ?></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Giá</label>
      <input type="number" name="price" step="0.01" class="form-control" value="<?= htmlspecialchars($service['price']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Khách hàng *</label>
      <select name="customer_id" class="form-select" required>
        <option value="">-- Chọn khách hàng --</option>
        <?php while ($row = $customers->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>" <?= $row['id'] == $service['customer_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($row['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày bắt đầu</label>
      <input type="date" name="start_date" class="form-control" value="<?= htmlspecialchars($service['start_date']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày hết hạn</label>
      <input type="date" name="expiry_date" class="form-control" value="<?= htmlspecialchars($service['expiry_date']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Trạng thái</label>
      <select name="status" class="form-select">
        <option value="active" <?= $service['status'] == 'active' ? 'selected' : '' ?>>Hoạt động</option>
        <option value="suspended" <?= $service['status'] == 'suspended' ? 'selected' : '' ?>>Tạm ngưng</option>
        <option value="expired" <?= $service['status'] == 'expired' ? 'selected' : '' ?>>Hết hạn</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Ghi chú</label>
      <textarea name="notes" class="form-control"><?= htmlspecialchars($service['notes']) ?></textarea>
    </div>
    <button class="btn btn-primary">Cập nhật</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
