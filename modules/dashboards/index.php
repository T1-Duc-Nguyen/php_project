<?php
// File: modules/dashboard/index.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

if (!is_logged_in()) {
  header("Location: ../../login.php");
  exit();
}

$user = $_SESSION['user'];
$role = $user['role_name']; // admin, technician, sales, viewer

function count_table($conn, $table) {
  $res = $conn->query("SELECT COUNT(*) AS total FROM $table");
  $row = $res->fetch_assoc();
  return $row['total'];
}

function count_users_by_role($conn, $excludeAdmin = true) {
  $sql = "SELECT COUNT(*) AS total FROM users";
  if ($excludeAdmin) {
    $sql .= " WHERE role_id != 1"; // 1 = admin
  }
  $res = $conn->query($sql);
  $row = $res->fetch_assoc();
  return $row['total'];
}

$total_customers     = count_table($conn, 'customers');
$total_domains       = count_table($conn, 'domains');
$total_emails        = count_table($conn, 'emails');
$total_hostings      = count_table($conn, 'hostings');
$total_websites      = count_table($conn, 'websites');
$total_users         = count_users_by_role($conn);
$total_transactions  = count_table($conn, 'transactions');

$warning_days = 7;
$today = date('Y-m-d');
$warning_date = date('Y-m-d', strtotime("+$warning_days days"));

function count_expiring($conn, $table) {
  global $today, $warning_date;
  $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM $table WHERE expiry_date BETWEEN ? AND ?");
  $stmt->bind_param("ss", $today, $warning_date);
  $stmt->execute();
  $res = $stmt->get_result()->fetch_assoc();
  return $res['total'];
}

if ($role === 'admin' || $role === 'technician') {
  $exp_domains  = count_expiring($conn, 'domains');
  $exp_emails   = count_expiring($conn, 'emails');
  $exp_hostings = count_expiring($conn, 'hostings');
}
?>

<div class="container mt-4">
  <h3 class="text-white mb-4 fw-bold">🎯 Tổng quan hệ thống CRM</h3>

  <div class="row g-4">
    <?php
    $cards = [
      ['title' => 'Khách hàng', 'count' => $total_customers, 'icon' => 'bi-person-lines-fill', 'bg' => 'primary'],
      ['title' => 'Domain', 'count' => $total_domains, 'icon' => 'bi-globe', 'bg' => 'info'],
      ['title' => 'Email', 'count' => $total_emails, 'icon' => 'bi-envelope-at-fill', 'bg' => 'success'],
      ['title' => 'Hosting', 'count' => $total_hostings, 'icon' => 'bi-hdd-network', 'bg' => 'warning'],
      ['title' => 'Website', 'count' => $total_websites, 'icon' => 'bi-window', 'bg' => 'dark'],
      ['title' => 'Nhân viên', 'count' => $total_users, 'icon' => 'bi-people-fill', 'bg' => 'secondary']
    ];
    foreach ($cards as $card): ?>
      <div class="col-md-2">
        <div class="card text-white bg-<?= $card['bg'] ?> shadow">
          <div class="card-body text-center">
            <i class="bi <?= $card['icon'] ?> fs-2"></i>
            <h6 class="mt-2"><?= $card['title'] ?></h6>
            <p class="fs-5 fw-bold"><?= $card['count'] ?></p>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <?php if ($role === 'admin' || $role === 'technician'): ?>
  <div class="row mt-4 g-4">
    <div class="col-md-4">
      <div class="card shadow bg-danger text-white">
        <div class="card-body text-center">
          <i class="bi bi-exclamation-circle-fill fs-2"></i>
          <h6 class="mt-2">Domain sắp hết hạn</h6>
          <p class="fs-4 fw-bold"><?= $exp_domains ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow bg-danger text-white">
        <div class="card-body text-center">
          <i class="bi bi-exclamation-triangle-fill fs-2"></i>
          <h6 class="mt-2">Email sắp hết hạn</h6>
          <p class="fs-4 fw-bold"><?= $exp_emails ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card shadow bg-danger text-white">
        <div class="card-body text-center">
          <i class="bi bi-exclamation-octagon-fill fs-2"></i>
          <h6 class="mt-2">Hosting sắp hết hạn</h6>
          <p class="fs-4 fw-bold"><?= $exp_hostings ?></p>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($role === 'admin' || $role === 'technician' || $role === 'sales'): ?>
  <div class="mt-5">
    <h5 class="text-white">💰 Giao dịch gần đây</h5>

    <?php
    // Pagination setup
    $limit = 5;
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $offset = ($page - 1) * $limit;

    // Count total for pagination
    $countRes = $conn->query("SELECT COUNT(*) AS total FROM transactions");
    $totalTransactions = $countRes->fetch_assoc()['total'];
    $totalPages = ceil($totalTransactions / $limit);

    // Get transactions
    $stmt = $conn->prepare("SELECT t.*, c.name AS customer_name 
                            FROM transactions t 
                            JOIN customers c ON t.customer_id = c.id 
                            ORDER BY t.transaction_date DESC 
                            LIMIT ?, ?");
    $stmt->bind_param("ii", $offset, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    ?>

    <div class="table-responsive">
      <table class="table table-striped table-bordered table-hover bg-white">
        <thead class="table-dark">
          <tr>
            <th>Khách hàng</th>
            <th>Số tiền</th>
            <th>Ngày</th>
            <th>Ghi chú</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['customer_name']) ?></td>
            <td><?= number_format($row['amount']) ?>đ</td>
            <td><?= date('d/m/Y H:i:s', strtotime($row['transaction_date'])) ?></td>
            <td><?= htmlspecialchars($row['note']) ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages > 1): ?>
      <nav class="mt-3">
        <ul class="pagination justify-content-center">
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
              <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
            </li>
          <?php endfor; ?>
        </ul>
      </nav>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<?php require_once '../../templates/footer.php'; ?>
