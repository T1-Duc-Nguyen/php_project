<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

// Phân trang
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Tổng số dòng
$totalStmt = $conn->query("SELECT COUNT(*) AS total FROM websites");
$total = $totalStmt->fetch_assoc()['total'];
$totalPages = ceil($total / $limit);

// Truy vấn websites + domain + khách hàng + người tạo + vai trò
$stmt = $conn->prepare("
  SELECT w.*, c.name AS customer_name, d.domain_name,
         u.full_name AS created_by_name, r.role_name
  FROM websites w
  JOIN customers c ON w.customer_id = c.id
  LEFT JOIN domains d ON w.domain_id = d.id
  LEFT JOIN users u ON w.created_by = u.id
  LEFT JOIN roles r ON u.role_id = r.id
  ORDER BY w.created_date DESC
  LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container mt-4">
  <h4>Danh sách Website</h4>
  <a href="add.php" class="btn btn-success mb-3">+ Thêm Website</a>

  <table class="table table-bordered table-hover">
    <thead class="table-light">
      <tr>
        <th>URL</th>
        <th>Tên miền</th>
        <th>Khách hàng</th>
        <th>Ngày tạo</th>
        <th>Trạng thái</th>
        <th>Người tạo</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['website_url']) ?></td>
          <td><?= htmlspecialchars($row['domain_name'] ?? 'Chưa gán') ?></td>
          <td><?= htmlspecialchars($row['customer_name']) ?></td>
          <td><?= date('d/m/Y', strtotime($row['created_date'])) ?></td>
          <td>
            <?php
              $status = $row['status'];
              $statusText = match ($status) {
                'active' => 'Hoạt động',
                'maintenance' => 'Bảo trì',
                'offline' => 'Ngưng hoạt động',
                default => ucfirst($status)
              };
              $badge = match ($status) {
                'active' => 'success',
                'maintenance' => 'warning',
                'offline' => 'secondary',
                default => 'dark'
              };
            ?>
            <span class="badge bg-<?= $badge ?>"><?= $statusText ?></span>
          </td>
          <td>
            <?= htmlspecialchars($row['created_by_name'] ?? 'Không rõ') ?>
            <?php if (!empty($row['role_name'])): ?>
              <span class="text-muted small">(<?= htmlspecialchars($row['role_name']) ?>)</span>
            <?php endif; ?>
          </td>
          <td>
            <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">Sửa</a>
            <?php if ($_SESSION['user']['role_name'] === 'admin'): ?>
              <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xác nhận xóa khách hàng?')">Xóa</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <!-- Phân trang -->
  <?php if ($totalPages > 1): ?>
    <nav>
      <ul class="pagination">
        <?php if ($page > 1): ?>
          <li class="page-item"><a class="page-link" href="?page=<?= $page - 1 ?>">«</a></li>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
          <li class="page-item"><a class="page-link" href="?page=<?= $page + 1 ?>">»</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  <?php endif; ?>
</div>

<?php require_once '../../templates/footer.php'; ?>
