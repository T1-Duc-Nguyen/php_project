<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

// Chỉ admin hoặc technician được phép sửa
if (!in_array($_SESSION['user']['role_name'], ['admin', 'technician'])) {
  echo "<script>alert('Bạn không có quyền truy cập trang này.'); window.location='index.php';</script>";
  exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit();
}
$id = intval($_GET['id']);

// Lấy website cũ
$stmt = $conn->prepare("SELECT * FROM websites WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$website = $result->fetch_assoc();

if (!$website) {
  header("Location: index.php");
  exit();
}

// Lấy khách hàng & domain
$customers = $conn->query("SELECT id, name FROM customers ORDER BY name");
$domains = $conn->query("SELECT d.id, d.domain_name, c.name as customer_name FROM domains d JOIN customers c ON d.customer_id = c.id ORDER BY d.domain_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $url = trim($_POST['website_url']);
  $platform = trim($_POST['platform']);
  $created_date = $_POST['created_date'];
  $expiry_date = $_POST['expiry_date'];
  $status = $_POST['status'];
  $customer_id = intval($_POST['customer_id']);
  $domain_id = intval($_POST['domain_id']);
  $updated_by = $_SESSION['user']['id'];

  if ($url === '' || $customer_id === 0 || $domain_id === 0) {
    $error = "Vui lòng nhập đầy đủ thông tin.";
  } else {
    $stmt = $conn->prepare("UPDATE websites SET website_url=?, platform=?, created_date=?, expiry_date=?, status=?, customer_id=?, domain_id=?, updated_by=? WHERE id=?");
    $stmt->bind_param("ssssssiii", $url, $platform, $created_date, $expiry_date, $status, $customer_id, $domain_id, $updated_by, $id);
    
    if ($stmt->execute()) {
      // ✅ Ghi log thay đổi
      $changes = [];

      if ($website['website_url'] !== $url)        $changes[] = "URL: {$website['website_url']} => $url";
      if ($website['platform'] !== $platform)      $changes[] = "Nền tảng: {$website['platform']} => $platform";
      if ($website['created_date'] !== $created_date) $changes[] = "Ngày tạo: {$website['created_date']} => $created_date";
      if ($website['expiry_date'] !== $expiry_date)   $changes[] = "Hết hạn: {$website['expiry_date']} => $expiry_date";
      if ($website['status'] !== $status)          $changes[] = "Trạng thái: {$website['status']} => $status";
      if ($website['customer_id'] != $customer_id) $changes[] = "KH ID: {$website['customer_id']} => $customer_id";
      if ($website['domain_id'] != $domain_id)     $changes[] = "Domain ID: {$website['domain_id']} => $domain_id";

      if (!empty($changes)) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
        $action = "Sửa website";
        $desc = "ID={$id} - " . implode("; ", $changes);
        $logStmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $logStmt->bind_param("isss", $updated_by, $action, $desc, $ip);
        $logStmt->execute();
      }

      header("Location: index.php");
      exit();
    } else {
      $error = "Lỗi khi cập nhật website.";
    }
  }
}
?>

<div class="container mt-4">
  <h4>Sửa Website</h4>
  <?php if (isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">URL *</label>
      <input type="text" name="website_url" class="form-control" value="<?= htmlspecialchars($website['website_url']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Nền tảng</label>
      <input type="text" name="platform" class="form-control" value="<?= htmlspecialchars($website['platform']) ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày đăng ký</label>
      <input type="date" name="created_date" class="form-control" value="<?= $website['created_date'] ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày hết hạn</label>
      <input type="date" name="expiry_date" class="form-control" value="<?= $website['expiry_date'] ?>">
    </div>
    <div class="mb-3">
      <label class="form-label">Trạng thái</label>
      <select name="status" class="form-select">
        <option value="active" <?= $website['status'] == 'active' ? 'selected' : '' ?>>Hoạt động</option>
        <option value="maintenance" <?= $website['status'] == 'maintenance' ? 'selected' : '' ?>>Bảo trì</option>
        <option value="offline" <?= $website['status'] == 'offline' ? 'selected' : '' ?>>Ngưng hoạt động</option>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Khách hàng *</label>
      <select name="customer_id" class="form-select" required>
        <?php while ($row = $customers->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>" <?= $row['id'] == $website['customer_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($row['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="form-label">Tên miền *</label>
      <select name="domain_id" class="form-select" required>
        <?php while ($row = $domains->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>" <?= $row['id'] == $website['domain_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($row['domain_name'] . ' (' . $row['customer_name'] . ')') ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <button class="btn btn-primary">Cập nhật</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>
<?php require_once '../../templates/footer.php'; ?>
