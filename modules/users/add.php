<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

if (!is_admin()) {
    echo "<script>alert('Chỉ admin được phép truy cập.'); window.location='../../index.php';</script>";
    exit();
}

$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username']);
    $raw_password = $_POST['password'];
    $role_id   = (int)$_POST['role_id'];
    $full_name = trim($_POST['full_name']);
    $email     = trim($_POST['email']);

    if ($username === '' || $raw_password === '' || !$role_id) {
        $error = 'Vui lòng nhập đầy đủ thông tin.';
    } elseif ($role_id == 1) {
        $error = 'Không thể tạo tài khoản có quyền admin.';
    } else {
        // Kiểm tra tài khoản đã tồn tại
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'Tên đăng nhập đã tồn tại.';
        } else {
            // Băm mật khẩu
            $hashed_password = password_hash($raw_password, PASSWORD_DEFAULT);

            // Thêm user
            $stmt = $conn->prepare("
                INSERT INTO users (username, password, full_name, email, role_id, created_at, is_active) 
                VALUES (?, ?, ?, ?, ?, NOW(), 1)
            ");
            $stmt->bind_param("ssssi", $username, $hashed_password, $full_name, $email, $role_id);

            if ($stmt->execute()) {
                $success = '✅ Tài khoản đã được tạo.';

                // 🔐 Ghi log
                $log_stmt = $conn->prepare("
                    INSERT INTO logs (user_id, ip_address, action, description) 
                    VALUES (?, ?, ?, ?)
                ");
                $log_user_id = $_SESSION['user']['id'];
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $log_action = "Tạo tài khoản";
                $log_description = "Đã tạo tài khoản mới: '$username' (vai trò ID: $role_id)";
                $log_stmt->bind_param("isss", $log_user_id, $ip_address, $log_action, $log_description);
                $log_stmt->execute();
            } else {
                $error = '❌ Lỗi khi tạo tài khoản.';
            }
        }
    }
}

$roles = $conn->query("SELECT * FROM roles WHERE id != 1"); // Ẩn vai trò admin
?>


<div class="container mt-4">
  <h4>Thêm Tài khoản Nhân viên</h4>

  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

  <form method="post">
    <div class="mb-3">
      <label>Tên đăng nhập</label>
      <input type="text" name="username" class="form-control" required>
    </div>

    <div class="mb-3">
      <label>Mật khẩu</label>
      <input type="text" name="password" class="form-control" required>
    </div>

    <div class="mb-3">
      <label>Họ tên nhân viên</label>
      <input type="text" name="full_name" class="form-control">
    </div>

    <div class="mb-3">
      <label>Email</label>
      <input type="email" name="email" class="form-control">
    </div>

    <div class="mb-3">
      <label>Vai trò</label>
      <select name="role_id" class="form-select" required>
        <option value="">-- Chọn vai trò --</option>
        <?php while ($r = $roles->fetch_assoc()): ?>
          <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['role_name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>

    <button class="btn btn-primary">Tạo tài khoản</button>
    <a href="index.php" class="btn btn-secondary">Quay lại</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
