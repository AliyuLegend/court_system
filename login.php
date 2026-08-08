<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (is_logged_in()) { header('Location: dashboard.php'); exit; }

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            $result = login_user($email, $password, $conn);
            if (isset($result['success'])) {
                header('Location: dashboard.php');
                exit;
            } else {
                $error = $result['error'];
            }
        }
    }
}

$page_title = 'Login';
$base_path = '';
include 'includes/header.php';
?>

<div class="auth-page">
  <div class="container">
    <div class="row justify-content-center align-items-center min-vh-75">
      <div class="col-md-5 col-lg-4">
        <div class="auth-card">
          <div class="auth-header">
            <div class="auth-icon"><i class="fas fa-balance-scale"></i></div>
            <h4 class="auth-title">Welcome Back</h4>
            <p class="auth-sub">Sign in to Magistrate Court Lafia Filing System</p>
          </div>
          <?php if ($error): ?>
          <div class="alert alert-danger alert-sm"><i class="fas fa-exclamation-circle me-2"></i><?= h($error) ?></div>
          <?php endif; ?>
          <form method="POST" action="login.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <div class="mb-3">
              <label class="form-label">Email Address</label>
              <div class="input-icon-group">
                <span class="input-icon"><i class="fas fa-envelope"></i></span>
                <input type="email" name="email" class="form-control input-with-icon" value="<?= h($email) ?>" placeholder="your@email.com" required autofocus>
              </div>
            </div>
            <div class="mb-4">
              <label class="form-label">Password</label>
              <div class="input-icon-group">
                <span class="input-icon"><i class="fas fa-lock"></i></span>
                <input type="password" name="password" class="form-control input-with-icon" placeholder="Enter your password" required>
                <button type="button" class="btn-toggle-pw" onclick="togglePassword(this)"><i class="fas fa-eye"></i></button>
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-gold w-100 btn-lg">
              <i class="fas fa-sign-in-alt me-2"></i>Sign In
            </button>
          </form>
          <div class="auth-footer">
            <p>Don't have an account? <a href="register.php" class="auth-link">Register here</a></p>
            <!-- <p class="demo-note"><i class="fas fa-info-circle me-1"></i>Demo: Use emails from install.php with password <strong>Admin@123</strong></p> -->
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
