<?php
// File: templates/header.php
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../includes/auth.php';
$user = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>CRM HANOIWEB</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    body {
      background: linear-gradient(to right,rgb(22, 82, 105),rgb(36, 202, 127));
      min-height: 100vh;
    }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="/crm/modules/dashboards/index.php">CRM HANOIWEB</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    
    <div class="collapse navbar-collapse" id="navbarNav">
      <?php if ($user): ?>
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link" href="/crm/modules/customers/index.php">Khách hàng</a></li>
          <li class="nav-item"><a class="nav-link" href="/crm/modules/domains/index.php">Domain</a></li>
          <li class="nav-item"><a class="nav-link" href="/crm/modules/emails/index.php">Email</a></li>
          <li class="nav-item"><a class="nav-link" href="/crm/modules/hostings/index.php">Hosting</a></li>
          <li class="nav-item"><a class="nav-link" href="/crm/modules/websites/index.php">Website</a></li>
          <li class="nav-item"><a class="nav-link" href="/crm/modules/services/index.php">Dịch vụ</a></li>
          <li class="nav-item"><a class="nav-link" href="/crm/modules/transactions/index.php">Giao dịch</a></li>
          <li class="nav-item"><a class="nav-link" href="/crm/modules/logs/index.php">Log</a></li>
          <?php if (is_admin()): ?>
            <li class="nav-item"><a class="nav-link" href="/crm/modules/users/index.php">Nhân viên</a></li>
          <?php endif; ?>
        </ul>

        <ul class="navbar-nav">
          <li class="nav-item">
            <span class="nav-link text-light">
              👤 <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['role_name']) ?>)
            </span>
          </li>
          <li class="nav-item"><a class="nav-link" href="/crm/change_password.php">Đổi mật khẩu</a></li>
          <li class="nav-item"><a class="nav-link" href="/crm/logout.php">Đăng xuất</a></li>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</nav>
