<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

$limit = 4;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Đếm tổng số bản ghi
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM domains");
$count_stmt->execute();
$count_stmt->bind_result($total);
$count_stmt->fetch();
$count_stmt->close();

$total_pages = ceil($total / $limit);

// Truy vấn dữ liệu kèm thông tin người tạo + vai trò
$stmt = $conn->prepare("
  SELECT d.*, 
         c.name AS customer_name,
         u.full_name AS created_by_name,
         r.role_name
  FROM domains d
  JOIN customers c ON d.customer_id = c.id
  LEFT JOIN users u ON d.created_by = u.id
  LEFT JOIN roles r ON u.role_id = r.id
  ORDER BY d.expiry_date ASC
  LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container mt-4">
  <h4>Danh sách Tên miền</h4>
  <a href="add.php" class="btn btn-success mb-3">+ Thêm Tên miền</a>

  <table class="table table-bordered table-hover">
    <thead class="table-light">
      <tr>
        <th>Tên miền</th>
        <th>Khách hàng</th>
        <th>Nhà cung cấp</th>
        <th>Ngày đăng ký</th>
        <th>Ngày hết hạn</th>
        <th>Trạng thái</th>
        <th>Người tạo</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['domain_name']) ?></td>
          <td><?= htmlspecialchars($row['customer_name']) ?></td>
          <td><?= htmlspecialchars($row['registrar']) ?></td>
          <td><?= date('d/m/Y', strtotime($row['register_date'])) ?></td>
          <td><?= date('d/m/Y', strtotime($row['expiry_date'])) ?></td>
          <td>
            <?php
              $status = $row['status'];
              $badgeClass = match ($status) {
                'active' => 'success',
                'expired' => 'danger',
                'pending' => 'warning',
                default => 'secondary'
              };
            ?>
            <span class="badge bg-<?= $badgeClass ?>"><?= ucfirst($status) ?></span>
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
  <?php if ($total_pages > 1): ?>
    <nav>
      <ul class="pagination">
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
