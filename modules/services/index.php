<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

// Phân trang
$limit = 4;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Tổng số dịch vụ
$totalStmt = $conn->query("SELECT COUNT(*) AS total FROM services");
$total = $totalStmt->fetch_assoc()['total'];
$totalPages = ceil($total / $limit);

// Lấy danh sách dịch vụ + khách hàng + người tạo + vai trò
$stmt = $conn->prepare("
  SELECT s.*, c.name AS customer_name, u.full_name, r.role_name
  FROM services s
  LEFT JOIN customers c ON s.customer_id = c.id
  LEFT JOIN users u ON s.created_by = u.id
  LEFT JOIN roles r ON u.role_id = r.id
  ORDER BY s.created_at DESC
  LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container mt-4">
  <h4>Danh sách Dịch vụ</h4>

  <?php if (in_array($_SESSION['user']['role_name'], ['admin', 'technician'])): ?>
    <a href="add.php" class="btn btn-success mb-3">+ Thêm Dịch vụ</a>
  <?php endif; ?>

  <table class="table table-bordered table-hover">
    <thead class="table-light">
      <tr>
        <th>Tên dịch vụ</th>
        <th>Khách hàng</th>
        <th>Giá</th>
        <th>Trạng thái</th>
        <th>Ngày bắt đầu</th>
        <th>Ngày hết hạn</th>
        <th>Người tạo</th>
        <th>Hành động</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars($row['customer_name'] ?? 'Không rõ') ?></td>
          <td><?= is_numeric($row['price']) ? number_format($row['price'], 0, ',', '.') . ' đ' : '' ?></td>
          <td>
            <?php
              $status = strtolower($row['status']);
              $badge = match ($status) {
                'active' => 'success',
                'inactive' => 'secondary',
                'pending' => 'warning',
                'cancelled' => 'danger',
                default => 'dark'
              };
              echo "<span class='badge bg-{$badge}'>" . ucfirst($status) . "</span>";
            ?>
          </td>
          <td><?= $row['start_date'] ? date('d/m/Y', strtotime($row['start_date'])) : '' ?></td>
          <td><?= $row['expiry_date'] ? date('d/m/Y', strtotime($row['expiry_date'])) : '' ?></td>
          <td>
            <?= htmlspecialchars($row['full_name'] ?? 'Không rõ') ?>
            <?php if (!empty($row['role_name'])): ?>
              <span class="text-muted small">(<?= htmlspecialchars($row['role_name']) ?>)</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if (in_array($_SESSION['user']['role_name'], ['admin', 'technician'])): ?>
              <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">Sửa</a>
            <?php endif; ?>
            <?php if ($_SESSION['user']['role_name'] === 'admin'): ?>
              <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xác nhận xóa dịch vụ?')">Xóa</a>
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
          <li class="page-item <?= $i == $page ? 'active' : '' ?>">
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
