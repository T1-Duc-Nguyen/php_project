<?php
// File: modules/websites/add.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

$error = $success = '';

// Chỉ admin hoặc technician được phép thêm website
if (!in_array($_SESSION['user']['role_name'], ['admin', 'technician'])) {
  echo "<script>alert('Bạn không có quyền truy cập trang này.'); window.location='index.php';</script>";
  exit();
}

$stmt = $conn->prepare("SELECT id, name FROM customers ORDER BY name");
$stmt->execute();
$customers = $stmt->get_result();

$stmt2 = $conn->prepare("SELECT d.id, d.domain_name, c.name as customer_name 
                         FROM domains d 
                         JOIN customers c ON d.customer_id = c.id 
                         ORDER BY d.domain_name");
$stmt2->execute();
$domains = $stmt2->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $url = trim($_POST['website_url']);
  $platform = trim($_POST['platform']);
  $created_date = $_POST['created_date'];
  $expiry_date = $_POST['expiry_date'];
  $status = $_POST['status'];
  $customer_id = intval($_POST['customer_id']);
  $domain_id = intval($_POST['domain_id']);
  $created_by = $_SESSION['user']['id'];

  if ($url === '' || $customer_id === 0 || $domain_id === 0) {
    $error = "Vui lòng nhập đầy đủ thông tin bắt buộc.";
  } else {
    $check = $conn->prepare("SELECT id FROM websites WHERE website_url = ?");
    $check->bind_param("s", $url);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
      $error = "URL website đã tồn tại.";
    } else {
      $stmt = $conn->prepare("INSERT INTO websites 
        (website_url, platform, created_date, expiry_date, status, customer_id, domain_id, created_by) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
      $stmt->bind_param("ssssssii", $url, $platform, $created_date, $expiry_date, $status, $customer_id, $domain_id, $created_by);
      
      if ($stmt->execute()) {
        // ✅ Ghi log thêm website
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'N/A';

        // Lấy tên khách hàng và domain
        $custStmt = $conn->prepare("SELECT name FROM customers WHERE id = ?");
        $custStmt->bind_param("i", $customer_id);
        $custStmt->execute();
        $cust = $custStmt->get_result()->fetch_assoc();
        $customer_name = $cust['name'] ?? 'Không rõ';

        $domStmt = $conn->prepare("SELECT domain_name FROM domains WHERE id = ?");
        $domStmt->bind_param("i", $domain_id);
        $domStmt->execute();
        $dom = $domStmt->get_result()->fetch_assoc();
        $domain_name = $dom['domain_name'] ?? 'Không rõ';

        $action = "Thêm website";
        $desc = sprintf("URL: %s - Nền tảng: %s - Domain: %s - Trạng thái: %s - KH: %s (ID: %d)", 
                        $url, $platform, $domain_name, $status, $customer_name, $customer_id);
        $logStmt = $conn->prepare("INSERT INTO logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $logStmt->bind_param("isss", $created_by, $action, $desc, $ip);
        $logStmt->execute();

        $success = "Thêm website thành công.";
      } else {
        $error = "Lỗi khi thêm website.";
      }
    }
  }
}
?>


<div class="container mt-4">
  <h4>Thêm website</h4>
  <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>

  <form method="post">
    <div class="mb-3">
      <label class="form-label">URL *</label>
      <input type="text" name="website_url" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Nền tảng</label>
      <input type="text" name="platform" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày đăng ký</label>
      <input type="date" name="created_date" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Ngày hết hạn</label>
      <input type="date" name="expiry_date" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Trạng thái</label>
      <select name="status" class="form-select">
        <option value="active">Hoạt động</option>
        <option value="maintenance">Bảo trì</option>
        <option value="offline">Ngưng hoạt động</option>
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
    <div class="mb-3">
      <label class="form-label">Tên miền *</label>
      <select name="domain_id" class="form-select" required>
        <option value="">-- Chọn domain --</option>
        <?php while ($row = $domains->fetch_assoc()): ?>
          <option value="<?= $row['id'] ?>">
            <?= htmlspecialchars($row['domain_name'] . ' (' . $row['customer_name'] . ')') ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <button class="btn btn-primary">Lưu</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
