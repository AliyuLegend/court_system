<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin','registrar'], '../dashboard.php');

$id     = intval($_GET['id'] ?? 0);
$role   = $_SESSION['user_role'];
$uid    = $_SESSION['user_id'];
$errors = [];
$judges     = get_judges($conn);
$registrars = get_registrars($conn);

$stmt = $conn->prepare("SELECT * FROM cases WHERE id=?");
$stmt->bind_param("i",$id); $stmt->execute();
$case = $stmt->get_result()->fetch_assoc();
if (!$case) { $_SESSION['error']='Case not found.'; header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid token.';
    } else {
        $d = [
            'case_title'        => trim($_POST['case_title'] ?? ''),
            'case_type'         => $_POST['case_type'] ?? '',
            'plaintiff_name'    => trim($_POST['plaintiff_name'] ?? ''),
            'plaintiff_address' => trim($_POST['plaintiff_address'] ?? ''),
            'plaintiff_phone'   => trim($_POST['plaintiff_phone'] ?? ''),
            'plaintiff_email'   => trim($_POST['plaintiff_email'] ?? ''),
            'defendant_name'    => trim($_POST['defendant_name'] ?? ''),
            'defendant_address' => trim($_POST['defendant_address'] ?? ''),
            'defendant_phone'   => trim($_POST['defendant_phone'] ?? ''),
            'defendant_email'   => trim($_POST['defendant_email'] ?? ''),
            'description'       => trim($_POST['description'] ?? ''),
            'relief_sought'     => trim($_POST['relief_sought'] ?? ''),
            'priority'          => in_array($_POST['priority']??'', ['normal','urgent','high']) ? $_POST['priority'] : 'normal',
            'assigned_judge'    => intval($_POST['assigned_judge'] ?? 0) ?: null,
            'assigned_registrar'=> intval($_POST['assigned_registrar'] ?? 0) ?: null,
        ];
        if (empty($d['case_title'])) $errors[] = 'Case title required.';
        if (empty($d['plaintiff_name'])) $errors[] = 'Plaintiff name required.';
        if (empty($d['defendant_name'])) $errors[] = 'Defendant name required.';

        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE cases SET case_title=?,case_type=?,plaintiff_name=?,plaintiff_address=?,plaintiff_phone=?,plaintiff_email=?,defendant_name=?,defendant_address=?,defendant_phone=?,defendant_email=?,description=?,relief_sought=?,priority=?,assigned_judge=?,assigned_registrar=? WHERE id=?");
            $stmt->bind_param("ssssssssssssssii",
                $d['case_title'],$d['case_type'],
                $d['plaintiff_name'],$d['plaintiff_address'],$d['plaintiff_phone'],$d['plaintiff_email'],
                $d['defendant_name'],$d['defendant_address'],$d['defendant_phone'],$d['defendant_email'],
                $d['description'],$d['relief_sought'],$d['priority'],
                $d['assigned_judge'],$d['assigned_registrar'],$id
            );
            if ($stmt->execute()) {
                add_case_update($id, "Case details updated by " . $_SESSION['user_name'], 'Edit', $uid, $conn);
                $_SESSION['success'] = 'Case updated successfully.';
                header("Location: view.php?id=$id"); exit;
            } else {
                $errors[] = 'Update failed. Please try again.';
            }
        }
    }
}

$page_title = 'Edit Case';
$base_path  = '../';
include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-edit me-2"></i>Edit Case</h1>
    <p class="page-sub"><?= h($case['case_number']) ?></p></div>
    <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
  </div>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="content-card mb-4">
          <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-info-circle me-2"></i>Case Information</h5></div>
          <div class="row g-3 p-3">
            <div class="col-12"><label class="form-label">Case Title <span class="text-danger">*</span></label>
              <input type="text" name="case_title" class="form-control" value="<?= h($case['case_title']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Case Type</label>
              <select name="case_type" class="form-select">
                <?php foreach (['civil','criminal','family','commercial','land','other'] as $t): ?>
                <option value="<?= $t ?>" <?= $case['case_type']===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
                <?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Priority</label>
              <select name="priority" class="form-select">
                <?php foreach (['normal','urgent','high'] as $p): ?>
                <option value="<?= $p ?>" <?= $case['priority']===$p?'selected':'' ?>><?= ucfirst($p) ?></option>
                <?php endforeach; ?></select></div>
            <div class="col-12"><label class="form-label">Description</label>
              <textarea name="description" class="form-control" rows="5"><?= h($case['description']) ?></textarea></div>
            <div class="col-12"><label class="form-label">Relief Sought</label>
              <textarea name="relief_sought" class="form-control" rows="3"><?= h($case['relief_sought']) ?></textarea></div>
          </div>
        </div>
        <div class="content-card mb-4">
          <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-user me-2"></i>Plaintiff</h5></div>
          <div class="row g-3 p-3">
            <div class="col-md-6"><label class="form-label">Full Name <span class="text-danger">*</span></label><input type="text" name="plaintiff_name" class="form-control" value="<?= h($case['plaintiff_name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="plaintiff_phone" class="form-control" value="<?= h($case['plaintiff_phone']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="plaintiff_email" class="form-control" value="<?= h($case['plaintiff_email']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Address</label><textarea name="plaintiff_address" class="form-control" rows="2"><?= h($case['plaintiff_address']) ?></textarea></div>
          </div>
        </div>
        <div class="content-card mb-4">
          <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-user-slash me-2"></i>Defendant</h5></div>
          <div class="row g-3 p-3">
            <div class="col-md-6"><label class="form-label">Full Name <span class="text-danger">*</span></label><input type="text" name="defendant_name" class="form-control" value="<?= h($case['defendant_name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="defendant_phone" class="form-control" value="<?= h($case['defendant_phone']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="defendant_email" class="form-control" value="<?= h($case['defendant_email']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Address</label><textarea name="defendant_address" class="form-control" rows="2"><?= h($case['defendant_address']) ?></textarea></div>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="content-card mb-4 sticky-top" style="top:80px">
          <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-users-cog me-2"></i>Assignment</h5></div>
          <div class="p-3">
            <div class="mb-3"><label class="form-label">Assigned Judge</label>
              <select name="assigned_judge" class="form-select">
                <option value="">-- Not Assigned --</option>
                <?php foreach ($judges as $j): ?>
                <option value="<?= $j['id'] ?>" <?= $case['assigned_judge']==$j['id']?'selected':'' ?>><?= h($j['full_name']) ?></option>
                <?php endforeach; ?></select></div>
            <div class="mb-3"><label class="form-label">Assigned Registrar</label>
              <select name="assigned_registrar" class="form-select">
                <option value="">-- Not Assigned --</option>
                <?php foreach ($registrars as $r): ?>
                <option value="<?= $r['id'] ?>" <?= $case['assigned_registrar']==$r['id']?'selected':'' ?>><?= h($r['full_name']) ?></option>
                <?php endforeach; ?></select></div>
            <button type="submit" class="btn btn-gold w-100 btn-lg"><i class="fas fa-save me-2"></i>Save Changes</button>
            <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
<?php include '../includes/footer.php'; ?>
