<?php
// File: modules/users/index.php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

if (!is_admin()) {
    echo "<script>alert('Chỉ admin được phép truy cập.'); window.location='../../index.php';</script>";
    exit();
}

$current_admin_id = $_SESSION['user']['id'];

// ✅ Cấu hình phân trang
$limit = 4;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// ✅ Lấy tổng số bản ghi
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username != 'admin'");
$count_stmt->execute();
$count_stmt->bind_result($total_records);
$count_stmt->fetch();
$count_stmt->close();

$total_pages = ceil($total_records / $limit);

// ✅ Truy vấn danh sách user có phân trang
$stmt = $conn->prepare("
    SELECT u.id, u.username, u.full_name, r.role_name, u.created_at 
    FROM users u 
    JOIN roles r ON u.role_id = r.id 
    WHERE u.username != 'admin'
    ORDER BY u.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container mt-4">
  <h4>Quản lý Tài khoản Nhân viên</h4>
  <a href="add.php" class="btn btn-success mb-3">+ Thêm tài khoản</a>

  <table class="table table-bordered">
    <thead>
      <tr>
        <th>Tên đăng nhập</th>
        <th>Họ tên</th>
        <th>Vai trò</th>
        <th>Ngày tạo</th>
        <th>Hành động</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($row['username']) ?></td>
          <td><?= htmlspecialchars($row['full_name']) ?></td>
          <td><?= htmlspecialchars($row['role_name']) ?></td>
          <td><?= $row['created_at'] ?></td>
          <td>
            <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">Sửa</a>
            <?php if ($row['id'] != $current_admin_id): ?>
              <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Xác nhận xóa tài khoản?')">Xóa</a>
            <?php else: ?>
              <button class="btn btn-sm btn-secondary" disabled>Không xóa</button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <!-- ✅ Phân trang -->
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
