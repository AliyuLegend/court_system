<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin','registrar','judge'], '../dashboard.php');
$id     = intval($_GET['id']??0);
$role   = $_SESSION['user_role'];
$uid    = $_SESSION['user_id'];
$errors = [];
$judges = get_judges($conn);

$stmt = $conn->prepare("SELECT h.*, c.case_number, c.id case_db_id FROM hearings h JOIN cases c ON h.case_id=c.id WHERE h.id=?");
$stmt->bind_param("i",$id); $stmt->execute();
$hearing = $stmt->get_result()->fetch_assoc();
if (!$hearing) { $_SESSION['error']='Hearing not found.'; header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf_token($_POST['csrf_token']??'')) { $errors[]='Invalid token.'; }
    else {
        $d = [
            'hearing_date'   => $_POST['hearing_date']??'',
            'hearing_time'   => $_POST['hearing_time']??'',
            'hearing_type'   => $_POST['hearing_type']??'Mention',
            'courtroom'      => trim($_POST['courtroom']??''),
            'presiding_judge'=> intval($_POST['presiding_judge']??0) ?: null,
            'agenda'         => trim($_POST['agenda']??''),
            'notes'          => trim($_POST['notes']??''),
            'outcome'        => trim($_POST['outcome']??''),
            'next_hearing_date'=> $_POST['next_hearing_date']??null,
            'status'         => $_POST['status']??'scheduled',
        ];
        if (empty($d['hearing_date'])) $errors[]='Hearing date required.';
        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE hearings SET hearing_date=?,hearing_time=?,hearing_type=?,courtroom=?,presiding_judge=?,agenda=?,notes=?,outcome=?,next_hearing_date=?,status=? WHERE id=?");
            $nd = $d['next_hearing_date'] ?: null;
            $stmt->bind_param("ssssisssssi",$d['hearing_date'],$d['hearing_time'],$d['hearing_type'],$d['courtroom'],$d['presiding_judge'],$d['agenda'],$d['notes'],$d['outcome'],$nd,$d['status'],$id);
            if ($stmt->execute()) {
                add_case_update($hearing['case_db_id'], "Hearing on ".date('d M Y',strtotime($d['hearing_date']))." updated. Status: ".$d['status'].($d['outcome']?". Outcome: ".$d['outcome']:''), 'Hearing Update', $uid, $conn);
                $_SESSION['success']='Hearing updated successfully.';
                header("Location: view.php?id=$id"); exit;
            } else { $errors[]='Update failed.'; }
        }
    }
}
$page_title = 'Edit Hearing';
$base_path  = '../';
include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-edit me-2"></i>Edit Hearing</h1><p class="page-sub"><?= h($hearing['case_number']) ?></p></div>
    <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
  </div>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-calendar-alt me-2"></i>Update Hearing</h5></div>
        <form method="POST" class="p-4">
          <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Date <span class="text-danger">*</span></label><input type="date" name="hearing_date" class="form-control" value="<?= h($hearing['hearing_date']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Time</label><input type="time" name="hearing_time" class="form-control" value="<?= h($hearing['hearing_time']) ?>"></div>
            <div class="col-md-6"><label class="form-label">Type</label><select name="hearing_type" class="form-select">
              <?php foreach (['Mention','Hearing','Motion','Judgment','Arraignment','Bail','Other'] as $ht): ?>
              <option value="<?= $ht ?>" <?= $hearing['hearing_type']===$ht?'selected':'' ?>><?= $ht ?></option>
              <?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Courtroom</label><select name="courtroom" class="form-select">
              <?php foreach (['Court Room 1','Court Room 2','Court Room 3','Magistrate Chamber','Open Court'] as $cr): ?>
              <option value="<?= $cr ?>" <?= $hearing['courtroom']===$cr?'selected':'' ?>><?= $cr ?></option>
              <?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Judge</label><select name="presiding_judge" class="form-select"><option value="">-- Select --</option>
              <?php foreach ($judges as $j): ?><option value="<?= $j['id'] ?>" <?= $hearing['presiding_judge']==$j['id']?'selected':'' ?>><?= h($j['full_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select">
              <?php foreach (['scheduled','adjourned','completed','cancelled'] as $s): ?>
              <option value="<?= $s ?>" <?= $hearing['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
              <?php endforeach; ?></select></div>
            <div class="col-12"><label class="form-label">Agenda</label><textarea name="agenda" class="form-control" rows="2"><?= h($hearing['agenda']) ?></textarea></div>
            <div class="col-12"><label class="form-label">Hearing Notes</label><textarea name="notes" class="form-control" rows="3"><?= h($hearing['notes']) ?></textarea></div>
            <div class="col-12"><label class="form-label">Outcome / Decision</label><textarea name="outcome" class="form-control" rows="3"><?= h($hearing['outcome']) ?></textarea></div>
            <div class="col-12"><label class="form-label">Next Hearing Date</label><input type="date" name="next_hearing_date" class="form-control" value="<?= h($hearing['next_hearing_date']) ?>"></div>
            <div class="col-12 d-flex gap-2 mt-2">
              <button type="submit" class="btn btn-gold flex-fill"><i class="fas fa-save me-2"></i>Update Hearing</button>
              <a href="view.php?id=<?= $id ?>" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
