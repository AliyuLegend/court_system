<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (is_logged_in()) { header('Location: dashboard.php'); exit; }

$errors = [];
$data = ['full_name'=>'','email'=>'','phone'=>'','role'=>'public','bar_number'=>'','address'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request token. Please reload and try again.';
    } else {
        $data = [
            'full_name'  => trim($_POST['full_name'] ?? ''),
            'email'      => trim($_POST['email'] ?? ''),
            'phone'      => trim($_POST['phone'] ?? ''),
            'role'        => in_array($_POST['role']??'', ['lawyer','public']) ? $_POST['role'] : 'public',
            'bar_number' => trim($_POST['bar_number'] ?? ''),
            'address'    => trim($_POST['address'] ?? ''),
        ];
        $password   = $_POST['password'] ?? '';
        $password2  = $_POST['password2'] ?? '';

        if (empty($data['full_name']))   $errors[] = 'Full name is required.';
        if (empty($data['email']))        $errors[] = 'Email is required.';
        elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if (empty($password))             $errors[] = 'Password is required.';
        elseif (strlen($password) < 6)   $errors[] = 'Password must be at least 6 characters.';
        elseif ($password !== $password2) $errors[] = 'Passwords do not match.';
        if ($data['role'] === 'lawyer' && empty($data['bar_number'])) $errors[] = 'Bar number is required for lawyers.';

        if (empty($errors)) {
            // Check email exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $data['email']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $errors[] = 'Email address already registered. Please login.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (full_name, email, password, phone, role, bar_number, address) VALUES (?,?,?,?,?,?,?)");
                $stmt->bind_param("sssssss", $data['full_name'], $data['email'], $hash, $data['phone'], $data['role'], $data['bar_number'], $data['address']);
                if ($stmt->execute()) {
                    $_SESSION['success'] = 'Registration successful! Please login with your credentials.';
                    header('Location: login.php');
                    exit;
                } else {
                    $errors[] = 'Registration failed. Please try again.';
                }
            }
        }
    }
}

$page_title = 'Register';
$base_path = '';
include 'includes/header.php';
?>

<div class="auth-page">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-6">
        <div class="auth-card">
          <div class="auth-header">
            <div class="auth-icon"><i class="fas fa-user-plus"></i></div>
            <h4 class="auth-title">Create Account</h4>
            <p class="auth-sub">Register to access the Court Filing System</p>
          </div>
          <?php if ($errors): ?>
          <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
          <?php endif; ?>
          <form method="POST" action="register.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="full_name" class="form-control" value="<?= h($data['full_name']) ?>" placeholder="e.g. Barr. Amina Yusuf" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="<?= h($data['email']) ?>" placeholder="your@email.com" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Phone Number</label>
                <input type="tel" name="phone" class="form-control" value="<?= h($data['phone']) ?>" placeholder="08012345678">
              </div>
              <div class="col-md-6">
                <label class="form-label">Password <span class="text-danger">*</span></label>
                <div class="input-icon-group">
                  <input type="password" name="password" class="form-control" placeholder="Min. 6 characters" required>
                  <button type="button" class="btn-toggle-pw" onclick="togglePassword(this)"><i class="fas fa-eye"></i></button>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" name="password2" class="form-control" placeholder="Repeat password" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Account Type <span class="text-danger">*</span></label>
                <select name="role" class="form-select" id="roleSelect" onchange="toggleBarNumber()">
                  <option value="public" <?= $data['role']==='public'?'selected':'' ?>>Member of Public</option>
                  <option value="lawyer" <?= $data['role']==='lawyer'?'selected':'' ?>>Legal Practitioner (Lawyer)</option>
                </select>
              </div>
              <div class="col-md-6" id="barNumberDiv" style="display:<?= $data['role']==='lawyer'?'block':'none' ?>">
                <label class="form-label">NBA Bar Number</label>
                <input type="text" name="bar_number" class="form-control" value="<?= h($data['bar_number']) ?>" placeholder="e.g. NBA/12345">
              </div>
              <div class="col-12">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="2" placeholder="Your address"><?= h($data['address']) ?></textarea>
              </div>
            </div>
            <button type="submit" class="btn btn-gold w-100 btn-lg mt-4"><i class="fas fa-user-check me-2"></i>Create Account</button>
          </form>
          <div class="auth-footer">
            <p>Already have an account? <a href="login.php" class="auth-link">Sign in here</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
function toggleBarNumber() {
  var r = document.getElementById('roleSelect').value;
  document.getElementById('barNumberDiv').style.display = (r === 'lawyer') ? 'block' : 'none';
}
</script>
<?php include 'includes/footer.php'; ?>
