<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
require_once '../../templates/header.php';

if (!is_admin()) {
  echo "<script>alert('Chỉ admin được phép truy cập.'); window.location='index.php';</script>";
  exit();
}

if (!isset($_GET['id'])) {
  header("Location: index.php");
  exit();
}

$id = (int)$_GET['id'];
$error = $success = '';

// Không cho sửa tài khoản admin gốc
$stmt_check = $conn->prepare("SELECT username, role_id FROM users WHERE id = ?");
$stmt_check->bind_param("i", $id);
$stmt_check->execute();
$user_data = $stmt_check->get_result()->fetch_assoc();

if (!$user_data) {
  echo "<script>alert('Tài khoản không tồn tại.'); window.location='index.php';</script>";
  exit();
}
if ($user_data['username'] === 'admin' || $user_data['role_id'] == 1) {
  echo "<script>alert('Không thể chỉnh sửa tài khoản admin chính.'); window.location='index.php';</script>";
  exit();
}

// Lấy danh sách vai trò (không gồm admin)
$roles = $conn->query("SELECT id, role_name FROM roles WHERE id != 1");

// Lấy thông tin user
$stmt = $conn->prepare("SELECT id, username, role_id FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username']);
  $role_id = (int)$_POST['role'];
  $password = $_POST['password'];

  if ($username === '' || $role_id === 0) {
    $error = 'Vui lòng điền đủ thông tin.';
  } elseif ($role_id == 1) {
    $error = 'Không thể gán quyền admin cho tài khoản này.';
  } else {
    // Lưu giá trị cũ để log
    $old_username = $user['username'];
    $old_role_id = $user['role_id'];
    $changes = [];

    // Cập nhật username và vai trò
    $stmt = $conn->prepare("UPDATE users SET username = ?, role_id = ? WHERE id = ?");
    $stmt->bind_param("sii", $username, $role_id, $id);

    if ($stmt->execute()) {
      // Ghi nhận thay đổi
      if ($old_username !== $username) {
        $changes[] = "Tên đăng nhập: '$old_username' → '$username'";
      }

      if ($old_role_id != $role_id) {
        // Lấy tên vai trò từ CSDL
        $role_old = $conn->query("SELECT role_name FROM roles WHERE id = $old_role_id")->fetch_assoc()['role_name'];
        $role_new = $conn->query("SELECT role_name FROM roles WHERE id = $role_id")->fetch_assoc()['role_name'];
        $changes[] = "Vai trò: '$role_old' → '$role_new'";
      }

      if (!empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt2 = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt2->bind_param("si", $hashed_password, $id);
        $stmt2->execute();
        $changes[] = "Mật khẩu: đã thay đổi";
      }

      $success = 'Cập nhật tài khoản thành công!';
      $user['username'] = $username;
      $user['role_id'] = $role_id;

      // Ghi log nếu có thay đổi
      if (!empty($changes)) {
        $log_stmt = $conn->prepare("
          INSERT INTO logs (user_id, ip_address, action, description) 
          VALUES (?, ?, ?, ?)
        ");
        $log_user_id = $_SESSION['user']['id'];
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $log_action = "Cập nhật tài khoản";
        $log_description = "Đã cập nhật tài khoản ID $id: " . implode("; ", $changes);
        $log_stmt->bind_param("isss", $log_user_id, $ip_address, $log_action, $log_description);
        $log_stmt->execute();
      }

    } else {
      $error = 'Lỗi khi cập nhật.';
    }
  }
}

?>

<div class="container mt-4">
  <h4>Chỉnh sửa Tài khoản Nhân viên</h4>
  <?php if ($error) echo "<div class='alert alert-danger'>$error</div>"; ?>
  <?php if ($success) echo "<div class='alert alert-success'>$success</div>"; ?>

  <form method="post">
    <div class="mb-3">
      <label>Tên đăng nhập</label>
      <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
    </div>
    <div class="mb-3">
      <label>Vai trò</label>
      <select name="role" class="form-select" required>
        <?php while ($r = $roles->fetch_assoc()): ?>
          <option value="<?= $r['id'] ?>" <?= $r['id'] == $user['role_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($r['role_name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="mb-3">
      <label>Mật khẩu mới (để trống nếu không đổi)</label>
      <input type="text" name="password" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary">Cập nhật</button>
    <a href="index.php" class="btn btn-secondary">Hủy</a>
  </form>
</div>

<?php require_once '../../templates/footer.php'; ?>
