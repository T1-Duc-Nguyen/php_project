<?php
// File: modules/hostings/edit.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}
$id = intval($_GET['id']);

// Lấy thông tin hiện tại của hosting
$stmt = $conn->prepare("SELECT * FROM hostings WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$hosting = $result->fetch_assoc();

if (!$hosting) {
  header("Location: index.php");
  exit();
}

// Lấy danh sách khách hàng
$stmt = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt->execute();
$customers = $stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['hosting_name']);
  $disk_space = intval($_POST['disk_space']);
  $bandwidth = intval($_POST['bandwidth']);
  $register = $_POST['register_date'];
  $expiry = $_POST['expiry_date'];
  $status = $_POST['status'];
  $customer_id = intval($_POST['customer_id']);
  $updated_by = $_SESSION['user']['id'];

  if ($name === '' || $customer_id === 0) {
    $error = "Vui lòng nhập đầy đủ thông tin.";
  } else {
    $stmt = $conn->prepare("UPDATE hostings SET hosting_name=?, disk_space=?, bandwidth=?, register_date=?, expiry_date=?, status=?, customer_id=?, updated_by=? WHERE id=?");
    $stmt->bind_param("siisssiii", $name, $disk_space, $bandwidth, $register, $expiry, $status, $customer_id, $updated_by, $id);

    if ($stmt->execute()) {
      // Ghi log thay đổi (nếu có)
      $changes = [];
      if ($hosting['hosting_name'] !== $name) {
        $changes[] = "Tên: '{$hosting['hosting_name']}' → '$name'";
      }
      if ($hosting['disk_space'] != $disk_space) {
        $changes[] = "Dung lượng: {$hosting['disk_space']}MB → {$disk_space}MB";
      }
      if ($hosting['bandwidth'] != $bandwidth) {
        $changes[] = "Băng thông: {$hosting['bandwidth']}MB → {$bandwidth}MB";
      }
      if ($hosting['register_date'] !== $register) {
        $changes[] = "Đăng ký: {$hosting['register_date']} → $register";
      }
      if ($hosting['expiry_date'] !== $expiry) {
        $changes[] = "Hết hạn: {$hosting['expiry_date']} → $expiry";
      }
      if ($hosting['status'] !== $status) {
        $changes[] = "Trạng thái: {$hosting['status']} → $status";
      }
      if ($hosting['customer_id'] != $customer_id) {
        // Lấy tên khách hàng mới
        $cus_stmt = $conn->prepare("SELECT name FROM customers WHERE id = ?");
        $cus_stmt->bind_param("i", $customer_id);
        $cus_stmt->execute();
        $cus_res = $cus_stmt->get_result()->fetch_assoc();
        $new_customer = $cus_res['name'] ?? 'Không rõ';

        $cus_stmt = $conn->prepare("SELECT name FROM customers WHERE id = ?");
        $cus_stmt->bind_param("i", $hosting['customer_id']);
        $cus_stmt->execute();
        $cus_res = $cus_stmt->get_result()->fetch_assoc();
        $old_customer = $cus_res['name'] ?? 'Không rõ';

        $changes[] = "Khách hàng: $old_customer → $new_customer";
      }

      if (!empty($changes)) {
        $action = "Cập nhật hosting: $name";
        $description = implode(" | ", $changes);
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';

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
  <h4>Sửa Hosting</h4>
  <?php if (isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Tên Hosting *</label>
      <input type="text" name="hosting_name" class="form-control" value="<?= htmlspecialchars($hosting['hosting_name']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Dung lượng (MB)</label>
      <input type="number" name="disk_space" class="form-control" value="<?= htmlspecialchars($hosting['disk_space']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Băng thông (MB)</label>
      <input type="number" name="bandwidth" class="form-control" value="<?= htmlspecialchars($hosting['bandwidth']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày đăng ký</label>
      <input type="date" name="register_date" class="form-control" value="<?= $hosting['register_date'] ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày hết hạn</label>
      <input type="date" name="expiry_date" class="form-control" value="<?= $hosting['expiry_date'] ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Trạng thái</label>
      <select name="status" class="form-select">
        <option value="active" <?= $hosting['status'] == 'active' ? 'selected' : '' ?>>Hoạt động</option>
        <option value="expired" <?= $hosting['status'] == 'expired' ? 'selected' : '' ?>>Hết hạn</option>
        <option value="pending" <?= $hosting['status'] == 'pending' ? 'selected' : '' ?>>Chờ kích hoạt</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Khách hàng *</label>
      <select name="customer_id" class="form-select" required>
        <?php while ($row = $customers->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>" <?= $row['id'] == $hosting['customer_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($row['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <button class="btn btn-primary">Cập nhật</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
