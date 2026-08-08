<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin'], '../dashboard.php');
$errors = [];
$page_title = 'Add User';
$base_path  = '../';
$d = ['full_name'=>'','email'=>'','phone'=>'','role'=>'public','bar_number'=>'','address'=>''];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf_token($_POST['csrf_token']??'')) { $errors[]='Invalid token.'; }
    else {
        $d = [
            'full_name'  => trim($_POST['full_name']??''),
            'email'      => trim($_POST['email']??''),
            'phone'      => trim($_POST['phone']??''),
            'role'       => in_array($_POST['role']??'',['admin','judge','registrar','lawyer','public'])?$_POST['role']:'public',
            'bar_number' => trim($_POST['bar_number']??''),
            'address'    => trim($_POST['address']??''),
        ];
        $pw = $_POST['password']??''; $pw2 = $_POST['password2']??'';
        if (empty($d['full_name'])) $errors[]='Full name required.';
        if (empty($d['email']) || !filter_var($d['email'],FILTER_VALIDATE_EMAIL)) $errors[]='Valid email required.';
        if (empty($pw) || strlen($pw)<6) $errors[]='Password min. 6 characters.';
        if ($pw!==$pw2) $errors[]='Passwords do not match.';
        if (empty($errors)) {
            $chk = $conn->prepare("SELECT id FROM users WHERE email=?"); $chk->bind_param("s",$d['email']); $chk->execute();
            if ($chk->get_result()->num_rows>0) { $errors[]='Email already exists.'; }
            else {
                $hash = password_hash($pw, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (full_name,email,password,phone,role,bar_number,address,status) VALUES (?,?,?,?,?,?,?,'active')");
                $stmt->bind_param("sssssss",$d['full_name'],$d['email'],$hash,$d['phone'],$d['role'],$d['bar_number'],$d['address']);
                if ($stmt->execute()) { $_SESSION['success']='User created successfully.'; header('Location: users.php'); exit; }
                else { $errors[]='Failed to create user.'; }
            }
        }
    }
}
include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-user-plus me-2"></i>Add New User</h1></div>
    <a href="users.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
  </div>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-user me-2"></i>User Information</h5></div>
        <form method="POST" class="p-4">
          <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Full Name <span class="text-danger">*</span></label><input type="text" name="full_name" class="form-control" value="<?= h($d['full_name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" name="email" class="form-control" value="<?= h($d['email']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control" value="<?= h($d['phone']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Password <span class="text-danger">*</span></label><input type="password" name="password" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Confirm Password <span class="text-danger">*</span></label><input type="password" name="password2" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Role <span class="text-danger">*</span></label><select name="role" class="form-select">
              <?php foreach (['admin'=>'Administrator','judge'=>'Judge','registrar'=>'Registrar','lawyer'=>'Lawyer','public'=>'Public'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= $d['role']===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Bar Number (Lawyers)</label><input type="text" name="bar_number" class="form-control" value="<?= h($d['bar_number']) ?>"></div>
            <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= h($d['address']) ?></textarea></div>
            <div class="col-12 d-flex gap-2 mt-2">
              <button type="submit" class="btn btn-gold flex-fill"><i class="fas fa-user-plus me-2"></i>Create User</button>
              <a href="users.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
