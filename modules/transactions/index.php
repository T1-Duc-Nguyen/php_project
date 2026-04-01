<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

// Phân trang
$limit = 4;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Tổng số giao dịch
$totalStmt = $conn->prepare("SELECT COUNT(*) FROM transactions");
$totalStmt->execute();
$totalStmt->bind_result($total);
$totalStmt->fetch();
$totalStmt->close();
$totalPages = ceil($total / $limit);

// Truy vấn giao dịch kèm thông tin liên quan
$stmt = $conn->prepare("
  SELECT t.*, 
         c.name AS customer_name, 
         s.name AS service_name,
         u.full_name, r.role_name
  FROM transactions t
  JOIN customers c ON t.customer_id = c.id
  LEFT JOIN services s ON t.service_id = s.id
  LEFT JOIN users u ON t.created_by = u.id
  LEFT JOIN roles r ON u.role_id = r.id
  ORDER BY t.transaction_date DESC
  LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container mt-4">
  <h4>Lịch sử Giao dịch</h4>

  <?php if (in_array($_SESSION['user']['role_name'], ['admin', 'technician', 'sales'])): ?>
    <a href="add.php" class="btn btn-success mb-3">+ Thêm Giao dịch</a>
  <?php endif; ?>

  <table class="table table-bordered table-hover">
    <thead class="table-light">
      <tr>
        <th>Khách hàng</th>
        <th>Dịch vụ</th>
        <th>Ngày</th>
        <th>Số tiền</th>
        <th>Phương thức</th>
        <th>Ghi chú</th>
        <th>Người tạo</th>
        <th>Hành động</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['customer_name']) ?></td>
          <td><?= htmlspecialchars($row['service_name'] ?? '---') ?></td>
          <td><?= date('d/m/Y H:i:s', strtotime($row['transaction_date'])) ?></td>

          <td><?= number_format($row['amount'], 0, ',', '.') ?> đ</td>
          <td><?= htmlspecialchars($row['payment_method']) ?></td>
          <td><?= htmlspecialchars($row['note']) ?></td>
          <td>
            <?php
              $role = match ($row['role_name']) {
                'admin' => 'Quản trị viên',
                'technician' => 'Kỹ thuật viên',
                'sales' => 'Kinh doanh',
                'viewer' => 'Người xem',
                default => 'Không rõ'
              };
              echo htmlspecialchars($row['full_name'] ?? 'Không rõ') . " <span class='text-muted small'>($role)</span>";
            ?>
          </td>
          <td>
            <?php if (in_array($_SESSION['user']['role_name'], ['admin', 'technician', 'sales'])): ?>
              <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">Sửa</a>
            <?php endif; ?>
            <?php if ($_SESSION['user']['role_name'] === 'admin'): ?>
              <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xác nhận xóa giao dịch?')">Xóa</a>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <!-- PHÂN TRANG -->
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
