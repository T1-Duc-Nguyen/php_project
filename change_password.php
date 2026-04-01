<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

require_login(); // Đảm bảo đã đăng nhập

$success = '';
$error = '';

function is_password_strong($password) {
    return strlen($password) >= 6 && preg_match('/[A-Za-z]/', $password) && preg_match('/[0-9]/', $password);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if ($new !== $confirm) {
        $error = '❌ Mật khẩu mới không khớp.';
    } elseif (!is_password_strong($new)) {
        $error = '❌ Mật khẩu mới phải có ít nhất 6 ký tự, gồm cả chữ và số.';
    } else {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user']['id']);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();

        if (!$user || !password_verify($current, $user['password'])) {
            $error = '❌ Mật khẩu hiện tại không đúng.';
        } elseif (password_verify($new, $user['password'])) {
            $error = '❌ Mật khẩu mới không được trùng với mật khẩu hiện tại.';
        } else {
            $new_hash = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $new_hash, $_SESSION['user']['id']);

            if ($stmt->execute()) {
                $success = '✅ Đổi mật khẩu thành công!';

                // ✅ Ghi log
                $log_stmt = $conn->prepare("INSERT INTO logs (user_id, ip_address, action, description) VALUES (?, ?, ?, ?)");
                $log_user_id = $_SESSION['user']['id'];
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $log_action = "Đổi mật khẩu";
                $log_desc = "Người dùng ID $log_user_id đã đổi mật khẩu.";
                $log_stmt->bind_param("isss", $log_user_id, $ip_address, $log_action, $log_desc);
                $log_stmt->execute();
            } else {
                $error = '❌ Lỗi khi cập nhật mật khẩu.';
            }
        }
    }
}
?>
<?php require_once 'templates/header.php'; ?>
<div class="container mt-4">
  <h4>Đổi mật khẩu</h4>
  <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label>Mật khẩu hiện tại</label>
      <input type="password" name="current_password" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Mật khẩu mới</label>
      <input type="password" name="new_password" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Nhập lại mật khẩu mới</label>
      <input type="password" name="confirm_password" class="form-control" required>
    </div>
    <button class="btn btn-primary">Xác nhận đổi mật khẩu</button>
  </form>
</div>
<?php require_once 'templates/footer.php'; ?>
