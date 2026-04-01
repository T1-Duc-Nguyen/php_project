<?php
session_start();
require_once 'config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Lấy user theo username
    $stmt = $conn->prepare("
        SELECT u.*, r.role_name 
        FROM users u 
        JOIN roles r ON u.role_id = r.id 
        WHERE u.username = ? AND u.is_active = 1
    ");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($user = $res->fetch_assoc()) {
        // So sánh mật khẩu đã băm
        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role_id' => $user['role_id'],
                'role_name' => $user['role_name'],
                'full_name' => $user['full_name']
            ];
            header('Location: modules/dashboards/index.php');
            exit();
        }
    }

    $error = 'Sai tài khoản hoặc mật khẩu!';
}
?>



<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đăng nhập - CRM</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="css/login.css">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="login-box">
        <h4 class="text-center mb-4">Đăng nhập hệ thống CRM</h4>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post">
          <div class="mb-3">
            <label for="username">Tên đăng nhập</label>
            <input type="text" name="username" id="username" class="form-control" required>
          </div>
          <div class="mb-3">
            <label for="password">Mật khẩu</label>
            <input type="password" name="password" id="password" class="form-control" required>
          </div>
          <button class="btn btn-primary w-100">Đăng nhập</button>
        </form>
        <div class="mt-3 p-3 bg-light border rounded text-center">
          <small class="text-muted">
        🔐 <strong>Tài khoản Admin demo:</strong><br>
        Tài khoản: <strong>admin</strong><br>
        Mật khẩu: <strong>admin123</strong>
          </small>
         </div>
      </div>
    </div>
  </div>
</div>

</body>
</html>
