<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_login();
$uid = $_SESSION['user_id'];
$errors = [];
$page_title = 'My Profile';
$base_path = '';

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$uid); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD']==='POST' && verify_csrf_token($_POST['csrf_token']??'')) {
    $full_name = trim($_POST['full_name']??'');
    $phone     = trim($_POST['phone']??'');
    $address   = trim($_POST['address']??'');
    $bar_number= trim($_POST['bar_number']??'');
    if (empty($full_name)) $errors[] = 'Full name is required.';
    $pw  = $_POST['new_password']??'';
    $pw2 = $_POST['confirm_password']??'';
    if ($pw && strlen($pw)<6) $errors[] = 'New password must be at least 6 characters.';
    if ($pw && $pw!==$pw2) $errors[] = 'Passwords do not match.';
    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE users SET full_name=?,phone=?,address=?,bar_number=? WHERE id=?");
        $stmt->bind_param("ssssi",$full_name,$phone,$address,$bar_number,$uid);
        $stmt->execute();
        if ($pw) {
            $hash = password_hash($pw, PASSWORD_DEFAULT);
            $p = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $p->bind_param("si",$hash,$uid); $p->execute();
        }
        $_SESSION['user_name'] = $full_name;
        $_SESSION['success'] = 'Profile updated successfully.';
        header('Location: profile.php'); exit;
    }
    $stmt2 = $conn->prepare("SELECT * FROM users WHERE id=?");
    $stmt2->bind_param("i",$uid); $stmt2->execute();
    $user = $stmt2->get_result()->fetch_assoc();
}

// User's case count
$cstmt = $conn->prepare("SELECT COUNT(*) c FROM cases WHERE filed_by=?");
$cstmt->bind_param("i",$uid); $cstmt->execute();
$my_cases = $cstmt->get_result()->fetch_assoc()['c'];

include 'includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-user-circle me-2"></i>My Profile</h1><p class="page-sub">Manage your account information</p></div>
  </div>
  <?= flash_message() ?>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach;?></ul></div><?php endif;?>
  <div class="row g-4">
    <div class="col-lg-4">
      <div class="content-card text-center p-4">
        <div class="profile-avatar"><?= strtoupper(substr($user['full_name'],0,1)) ?></div>
        <h4 class="mt-3 mb-1"><?= h($user['full_name']) ?></h4>
        <div class="mb-2"><?= role_badge($user['role']) ?> <?= status_badge($user['status']) ?></div>
        <p class="text-muted mb-1"><i class="fas fa-envelope me-2"></i><?= h($user['email']) ?></p>
        <?php if ($user['phone']): ?><p class="text-muted mb-1"><i class="fas fa-phone me-2"></i><?= h($user['phone']) ?></p><?php endif; ?>
        <?php if ($user['bar_number']): ?><p class="text-muted mb-1"><i class="fas fa-id-card me-2"></i><?= h($user['bar_number']) ?></p><?php endif; ?>
        <hr>
        <div class="row g-2 text-center">
          <div class="col-6"><div class="stat-mini"><div class="sm-number"><?= $my_cases ?></div><div class="sm-label">Cases Filed</div></div></div>
          <div class="col-6"><div class="stat-mini"><div class="sm-number"><?= $user['last_login'] ? date('d M', strtotime($user['last_login'])) : 'N/A' ?></div><div class="sm-label">Last Login</div></div></div>
        </div>
        <p class="text-muted small mt-3">Member since <?= format_date($user['created_at']) ?></p>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-edit me-2"></i>Update Profile</h5></div>
        <form method="POST" class="p-4">
          <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Full Name <span class="text-danger">*</span></label><input type="text" name="full_name" class="form-control" value="<?= h($user['full_name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control" value="<?= h($user['phone']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Email <small class="text-muted">(contact admin to change)</small></label><input type="email" class="form-control" value="<?= h($user['email']) ?>" disabled></div>
            <?php if ($user['role']==='lawyer'): ?>
            <div class="col-md-6"><label class="form-label">NBA Bar Number</label><input type="text" name="bar_number" class="form-control" value="<?= h($user['bar_number']) ?>"></div>
            <?php endif; ?>
            <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= h($user['address']) ?></textarea></div>
            <div class="col-12"><hr><h6 class="text-muted">Change Password <small>(leave blank to keep current)</small></h6></div>
            <div class="col-md-6"><label class="form-label">New Password</label>
              <div class="input-icon-group"><input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters">
              <button type="button" class="btn-toggle-pw" onclick="togglePassword(this)"><i class="fas fa-eye"></i></button></div></div>
            <div class="col-md-6"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" class="form-control" placeholder="Repeat password"></div>
            <div class="col-12"><button type="submit" class="btn btn-gold"><i class="fas fa-save me-2"></i>Save Changes</button></div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
