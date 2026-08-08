<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin'], '../dashboard.php');
$id     = intval($_GET['id']??0);
$errors = [];
$page_title = 'Edit User';
$base_path  = '../';

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i",$id); $stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if (!$user) { $_SESSION['error']='User not found.'; header('Location: users.php'); exit; }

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
            'status'     => in_array($_POST['status']??'',['active','inactive','suspended'])?$_POST['status']:'active',
        ];
        if (empty($d['full_name'])) $errors[]='Full name required.';
        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE users SET full_name=?,email=?,phone=?,role=?,bar_number=?,address=?,status=? WHERE id=?");
            $stmt->bind_param("sssssssi",$d['full_name'],$d['email'],$d['phone'],$d['role'],$d['bar_number'],$d['address'],$d['status'],$id);
            if ($stmt->execute()) {
                $pw = $_POST['new_password']??'';
                if ($pw && strlen($pw)>=6) {
                    $hash = password_hash($pw, PASSWORD_DEFAULT);
                    $p = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                    $p->bind_param("si",$hash,$id); $p->execute();
                }
                $_SESSION['success']='User updated successfully.';
                header('Location: users.php'); exit;
            } else { $errors[]='Update failed.'; }
        }
    }
}
include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-user-edit me-2"></i>Edit User</h1><p class="page-sub"><?= h($user['full_name']) ?></p></div>
    <a href="users.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
  </div>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-user me-2"></i>Edit Information</h5></div>
        <form method="POST" class="p-4">
          <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Full Name <span class="text-danger">*</span></label><input type="text" name="full_name" class="form-control" value="<?= h($user['full_name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= h($user['email']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="tel" name="phone" class="form-control" value="<?= h($user['phone']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Role</label><select name="role" class="form-select">
              <?php foreach (['admin'=>'Administrator','judge'=>'Judge','registrar'=>'Registrar','lawyer'=>'Lawyer','public'=>'Public'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= $user['role']===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select">
              <?php foreach (['active','inactive','suspended'] as $s): ?>
              <option value="<?= $s ?>" <?= $user['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Bar Number</label><input type="text" name="bar_number" class="form-control" value="<?= h($user['bar_number']) ?>"></div>
            <div class="col-md-6"><label class="form-label">New Password <small class="text-muted">(leave blank to keep)</small></label><input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters"></div>
            <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= h($user['address']) ?></textarea></div>
            <div class="col-12 d-flex gap-2 mt-2">
              <button type="submit" class="btn btn-gold flex-fill"><i class="fas fa-save me-2"></i>Save Changes</button>
              <a href="users.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
