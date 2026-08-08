<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$csrf_token = generate_csrf_token();
$unread_count = is_logged_in() ? get_unread_notifications_count($conn, $_SESSION['user_id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? h($page_title) . ' | ' : '' ?><?= COURT_NAME ?> - Online Filing System</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Crimson+Pro:ital,wght@0,300;0,400;0,600;0,700;1,400&family=Nunito:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<?php if (is_logged_in()): ?>
<!-- Authenticated Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark main-navbar sticky-top">
  <div class="container-fluid px-4">
    <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>dashboard.php">
      <div class="brand-icon me-2"><i class="fas fa-balance-scale"></i></div>
      <div>
        <div class="brand-title">MCL Filing System</div>
        <div class="brand-sub">Magistrate Court Lafia</div>
      </div>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-center gap-1">
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_URL ?>dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_URL ?>cases/index.php"><i class="fas fa-folder-open me-1"></i>Cases</a>
        </li>
        <?php if (can_manage_hearings($_SESSION['user_role'])): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_URL ?>hearings/index.php"><i class="fas fa-gavel me-1"></i>Hearings</a>
        </li>
        <?php endif; ?>
        <?php if (can_process_payments($_SESSION['user_role'])): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_URL ?>payments/index.php"><i class="fas fa-money-bill me-1"></i>Payments</a>
        </li>
        <?php endif; ?>
        <?php if ($_SESSION['user_role'] === 'admin'): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= BASE_URL ?>admin/index.php"><i class="fas fa-cogs me-1"></i>Admin</a>
        </li>
        <?php endif; ?>
        <li class="nav-item">
          <a class="nav-link position-relative" href="<?= BASE_URL ?>notifications.php">
            <i class="fas fa-bell"></i>
            <?php if ($unread_count > 0): ?>
            <span class="badge bg-danger notification-badge"><?= $unread_count ?></span>
            <?php endif; ?>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
            <div class="user-avatar-sm me-2"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
            <span class="d-none d-lg-inline"><?= h(explode(' ', $_SESSION['user_name'])[0]) ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><h6 class="dropdown-header"><?= h($_SESSION['user_name']) ?></h6></li>
            <li><span class="dropdown-item-text text-muted small"><?= role_badge($_SESSION['user_role']) ?></span></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
          </ul>
        </li>
      </ul>
    </div>
  </div>
</nav>
<div class="page-wrapper">
<?php else: ?>
<!-- Public Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark main-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>index.php">
      <div class="brand-icon me-2"><i class="fas fa-balance-scale"></i></div>
      <div>
        <div class="brand-title">MCL Filing System</div>
        <div class="brand-sub">Magistrate Court Lafia</div>
      </div>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>index.php"><i class="fas fa-home me-1"></i>Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a></li>
        <li class="nav-item"><a class="nav-link btn-nav ms-2" href="<?= BASE_URL ?>register.php"><i class="fas fa-user-plus me-1"></i>Register</a></li>
      </ul>
    </div>
  </div>
</nav>
<?php endif; ?>
