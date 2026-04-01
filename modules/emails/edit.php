<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}
$id = intval($_GET['id']);

// Lấy dữ liệu email hiện tại
$stmt = $conn->prepare("SELECT * FROM emails WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$email = $result->fetch_assoc();
if (!$email) {
  header("Location: index.php");
  exit();
}

// Lấy danh sách khách hàng
$stmt = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt->execute();
$customers = $stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email_address = trim($_POST['email_address']);
  $quota = intval($_POST['quota']);
  $register = $_POST['register_date'];
  $expiry = $_POST['expiry_date'];
  $status = $_POST['status'];
  $customer_id = intval($_POST['customer_id']);
  $updated_by = $_SESSION['user']['id'];

  if ($email_address === '' || $customer_id === 0) {
    $error = "Vui lòng nhập đầy đủ thông tin.";
  } else {
    $stmt = $conn->prepare("UPDATE emails 
                            SET email_address=?, quota=?, register_date=?, expiry_date=?, status=?, customer_id=?, updated_by=? 
                            WHERE id=?");
    $stmt->bind_param("sisssiii", $email_address, $quota, $register, $expiry, $status, $customer_id, $updated_by, $id);
    if ($stmt->execute()) {
      // Chỉ log các thay đổi
      $changes = [];

      if ($email['email_address'] !== $email_address) {
        $changes[] = "Email: '{$email['email_address']}' → '$email_address'";
      }
      if ($email['quota'] != $quota) {
        $changes[] = "Dung lượng: {$email['quota']}MB → {$quota}MB";
      }
      if ($email['register_date'] !== $register) {
        $changes[] = "Ngày đăng ký: {$email['register_date']} → $register";
      }
      if ($email['expiry_date'] !== $expiry) {
        $changes[] = "Ngày hết hạn: {$email['expiry_date']} → $expiry";
      }
      if ($email['status'] !== $status) {
        $changes[] = "Trạng thái: {$email['status']} → $status";
      }
      if ($email['customer_id'] != $customer_id) {
        // Lấy tên khách hàng mới và cũ
        $old_cus = $conn->prepare("SELECT name FROM customers WHERE id = ?");
        $old_cus->bind_param("i", $email['customer_id']);
        $old_cus->execute();
        $old_cus_name = $old_cus->get_result()->fetch_assoc()['name'] ?? 'Không rõ';

        $new_cus = $conn->prepare("SELECT name FROM customers WHERE id = ?");
        $new_cus->bind_param("i", $customer_id);
        $new_cus->execute();
        $new_cus_name = $new_cus->get_result()->fetch_assoc()['name'] ?? 'Không rõ';

        $changes[] = "Khách hàng: $old_cus_name → $new_cus_name";
      }

      if (!empty($changes)) {
        $action = "Cập nhật email: $email_address";
        $description = implode("; ", $changes);
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';

        $log_stmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $log_stmt->bind_param("isss", $updated_by, $action, $description, $ip);
        $log_stmt->execute();
      }

      header("Location: index.php");
      exit();
    } else {
      $error = "Lỗi khi cập nhật email.";
    }
  }
}
?>


<div class="container mt-4">
  <h4>Sửa Email doanh nghiệp</h4>
  <?php if (isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Email *</label>
      <input type="email" name="email_address" class="form-control" value="<?= htmlspecialchars($email['email_address']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Dung lượng (MB)</label>
      <input type="number" name="quota" class="form-control" value="<?= htmlspecialchars($email['quota']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày đăng ký</label>
      <input type="date" name="register_date" class="form-control" value="<?= htmlspecialchars($email['register_date']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày hết hạn</label>
      <input type="date" name="expiry_date" class="form-control" value="<?= htmlspecialchars($email['expiry_date']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Trạng thái</label>
      <select name="status" class="form-select">
        <option value="active" <?= $email['status'] == 'active' ? 'selected' : '' ?>>Hoạt động</option>
        <option value="expired" <?= $email['status'] == 'expired' ? 'selected' : '' ?>>Hết hạn</option>
        <option value="pending" <?= $email['status'] == 'pending' ? 'selected' : '' ?>>Chờ kích hoạt</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Khách hàng *</label>
      <select name="customer_id" class="form-select" required>
        <?php while ($row = $customers->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>" <?= $row['id'] == $email['customer_id'] ? 'selected' : '' ?>>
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
