<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

// Số dòng mỗi trang
$limit = 5;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Đếm tổng khách hàng
$count_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM customers");
$count_stmt->execute();
$count_result = $count_stmt->get_result()->fetch_assoc();
$total_customers = $count_result['total'];
$total_pages = ceil($total_customers / $limit);

// Lấy dữ liệu trang hiện tại, JOIN người tạo + vai trò
$stmt = $conn->prepare("
  SELECT c.*, u.full_name AS created_by_name, r.role_name
  FROM customers c
  LEFT JOIN users u ON c.created_by = u.id
  LEFT JOIN roles r ON u.role_id = r.id
  ORDER BY c.created_at DESC
  LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container mt-4">
  <h4>Danh sách Khách hàng</h4>

  <?php if (in_array($_SESSION['user']['role_name'], ['admin', 'sales', 'technician'])): ?>
    <a href="add.php" class="btn btn-success mb-3">+ Thêm Khách hàng</a>
  <?php endif; ?>

  <table class="table table-bordered table-hover">
    <thead class="table-light">
      <tr>
        <th>Tên</th>
        <th>Email</th>
        <th>Điện thoại</th>
        <th>Công ty</th>
        <th>Địa chỉ</th>
        <th>Người tạo</th>
        <th>Thao tác</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= htmlspecialchars($row['phone']) ?></td>
          <td><?= htmlspecialchars($row['company_name']) ?></td>
          <td><?= htmlspecialchars($row['address']) ?></td>
          <td>
            <?= htmlspecialchars($row['created_by_name']) ?>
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
