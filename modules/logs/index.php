<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

if (!is_logged_in()) {
  header("Location: ../../login.php");
  exit();
}

$user_id = $_SESSION['user']['id'];
$is_admin = ($_SESSION['user']['role_name'] === 'admin');

// Cảnh báo hết hạn trong 7 ngày
$warning_days = 7;
$today = date('Y-m-d');
$warning_date = date('Y-m-d', strtotime("+$warning_days days"));

// Hàm lấy dữ liệu sắp hết hạn
function get_expiring($conn, $table, $label, $column_name, $name_field) {
  global $today, $warning_date;
  $stmt = $conn->prepare("
    SELECT $table.*, c.name AS customer_name 
    FROM $table 
    JOIN customers c ON $table.customer_id = c.id 
    WHERE $column_name BETWEEN ? AND ?
    ORDER BY $column_name ASC
  ");
  $stmt->bind_param("ss", $today, $warning_date);
  $stmt->execute();
  return [$label, $stmt->get_result(), $name_field];
}

// Các bảng cần kiểm tra hết hạn
$expiring_soon = [];
$expiring_soon[] = get_expiring($conn, 'domains', 'Domain', 'expiry_date', 'domain_name');
$expiring_soon[] = get_expiring($conn, 'emails', 'Email', 'expiry_date', 'email_address');
$expiring_soon[] = get_expiring($conn, 'hostings', 'Hosting', 'expiry_date', 'hosting_name');
$expiring_soon[] = get_expiring($conn, 'services', 'Dịch vụ', 'expiry_date', 'name');

// Phân trang logs
$limit = 8;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Đếm tổng logs
if ($is_admin) {
  $count_stmt = $conn->prepare("SELECT COUNT(*) FROM logs");
} else {
  $count_stmt = $conn->prepare("SELECT COUNT(*) FROM logs WHERE user_id = ?");
  $count_stmt->bind_param("i", $user_id);
}
$count_stmt->execute();
$count_stmt->bind_result($total_logs);
$count_stmt->fetch();
$count_stmt->close();
$total_pages = ceil($total_logs / $limit);

// Lấy logs theo trang
if ($is_admin) {
  $stmt = $conn->prepare("
    SELECT logs.*, users.username 
    FROM logs 
    JOIN users ON logs.user_id = users.id 
    ORDER BY logs.log_time DESC 
    LIMIT ? OFFSET ?
  ");
  $stmt->bind_param("ii", $limit, $offset);
} else {
  $stmt = $conn->prepare("
    SELECT logs.*, users.username 
    FROM logs 
    JOIN users ON logs.user_id = users.id 
    WHERE logs.user_id = ? 
    ORDER BY logs.log_time DESC 
    LIMIT ? OFFSET ?
  ");
  $stmt->bind_param("iii", $user_id, $limit, $offset);
}
$stmt->execute();
$logs = $stmt->get_result();
?>

<div class="container mt-4">
  <h4>Nhật ký hệ thống & Cảnh báo</h4>

  <?php foreach ($expiring_soon as [$type, $res, $name_field]): ?>
    <?php if ($res->num_rows > 0): ?>
      <div class="alert alert-warning">
        <strong>Cảnh báo:</strong> Có <?= $res->num_rows ?> <?= strtolower($type) ?> sắp hết hạn trong <?= $warning_days ?> ngày.
      </div>
      <table class="table table-sm table-bordered mb-4">
        <thead class="table-light">
          <tr>
            <th><?= $type ?></th>
            <th>Khách hàng</th>
            <th>Ngày hết hạn</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $res->fetch_assoc()): ?>
            <tr>
              <td><?= htmlspecialchars($row[$name_field]) ?></td>
              <td><?= htmlspecialchars($row['customer_name']) ?></td>
              <td class="text-danger"><strong><?= htmlspecialchars($row['expiry_date']) ?></strong></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php endif; ?>
  <?php endforeach; ?>

  <h5 class="mt-5">Lịch sử thao tác (<?= $total_logs ?> dòng)</h5>
  <table class="table table-striped table-bordered">
    <thead>
      <tr>
        <th>Người dùng</th>
        <th>Hành động</th>
        <th>Mô tả</th>
        <th>Thời gian</th>
        <th>IP</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($log = $logs->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($log['username']) ?></td>
          <td><?= htmlspecialchars($log['action']) ?></td>
          <td><?= htmlspecialchars($log['description']) ?></td>
          <td><?= date('d/m/Y H:i:s', strtotime($log['log_time'])) ?></td>
          <td><?= $log['ip_address'] === '::1' ? 'localhost (::1)' : htmlspecialchars($log['ip_address'] ?? 'N/A') ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <!-- Phân trang -->
  <?php if ($total_pages > 1): ?>
    <nav>
      <ul class="pagination justify-content-center">
        <?php if ($page > 1): ?>
          <li class="page-item"><a class="page-link" href="?page=<?= $page - 1 ?>">«</a></li>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
          <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?>
          <li class="page-item"><a class="page-link" href="?page=<?= $page + 1 ?>">»</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  <?php endif; ?>
</div>

<?php require_once '../../templates/footer.php'; ?>
