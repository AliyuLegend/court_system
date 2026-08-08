<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin','registrar','judge'], '../dashboard.php');
$role   = $_SESSION['user_role'];
$uid    = $_SESSION['user_id'];
$errors = [];
$judges = get_judges($conn);
$case_id_pre = intval($_GET['case_id'] ?? 0);
$page_title = 'Schedule Hearing';
$base_path  = '../';

// Load cases for dropdown
$cases_q = $conn->query("SELECT id, case_number, case_title FROM cases WHERE status NOT IN ('closed','dismissed','appealed') ORDER BY case_number");
$all_cases = $cases_q->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf_token($_POST['csrf_token']??'')) { $errors[]='Invalid token.'; }
    else {
        $d = [
            'case_id'       => intval($_POST['case_id']??0),
            'hearing_date'  => $_POST['hearing_date']??'',
            'hearing_time'  => $_POST['hearing_time']??'',
            'hearing_type'  => $_POST['hearing_type']??'Mention',
            'courtroom'     => trim($_POST['courtroom']??'Court Room 1'),
            'presiding_judge'=> intval($_POST['presiding_judge']??0) ?: null,
            'agenda'        => trim($_POST['agenda']??''),
        ];
        if (!$d['case_id'])      $errors[]='Please select a case.';
        if (empty($d['hearing_date'])) $errors[]='Hearing date required.';
        if (empty($d['hearing_time'])) $errors[]='Hearing time required.';
        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO hearings (case_id,hearing_date,hearing_time,hearing_type,courtroom,presiding_judge,agenda,created_by) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->bind_param("issssssi", $d['case_id'],$d['hearing_date'],$d['hearing_time'],$d['hearing_type'],$d['courtroom'],$d['presiding_judge'],$d['agenda'],$uid);
            if ($stmt->execute()) {
                $hid = $conn->insert_id;
                // Get case info
                $cs = $conn->prepare("SELECT case_number, filed_by FROM cases WHERE id=?");
                $cs->bind_param("i",$d['case_id']); $cs->execute();
                $cinfo = $cs->get_result()->fetch_assoc();
                add_case_update($d['case_id'], "Hearing scheduled for " . date('d M Y', strtotime($d['hearing_date'])) . " at " . $d['hearing_time'] . " in " . $d['courtroom'], 'Hearing Scheduled', $uid, $conn);
                if ($cinfo['filed_by']) add_notification($cinfo['filed_by'],'Hearing Scheduled',"A hearing for case {$cinfo['case_number']} has been scheduled for ".date('d M Y',strtotime($d['hearing_date'])).".","cases/view.php?id={$d['case_id']}",'info',$conn);
                $_SESSION['success']='Hearing scheduled successfully.';
                header("Location: view.php?id=$hid"); exit;
            } else { $errors[]='Failed to schedule hearing.'; }
        }
    }
}

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-calendar-plus me-2"></i>Schedule Hearing</h1><p class="page-sub">Schedule a new court hearing</p></div>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
  </div>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="row justify-content-center">
    <div class="col-lg-7">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-calendar-alt me-2"></i>Hearing Details</h5></div>
        <form method="POST" class="p-4">
          <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Case <span class="text-danger">*</span></label>
              <select name="case_id" class="form-select" required>
                <option value="">-- Select Case --</option>
                <?php foreach ($all_cases as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $case_id_pre==$c['id']?'selected':'' ?>><?= h($c['case_number']) ?> — <?= h(mb_substr($c['case_title'],0,50)) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Hearing Date <span class="text-danger">*</span></label>
              <input type="date" name="hearing_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= h($_POST['hearing_date']??'') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Hearing Time <span class="text-danger">*</span></label>
              <input type="time" name="hearing_time" class="form-control" value="<?= h($_POST['hearing_time']??'09:00') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Hearing Type</label>
              <select name="hearing_type" class="form-select">
                <?php foreach (['Mention','Hearing','Motion','Judgment','Arraignment','Bail','Other'] as $ht): ?>
                <option value="<?= $ht ?>"><?= $ht ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Courtroom</label>
              <select name="courtroom" class="form-select">
                <?php foreach (['Court Room 1','Court Room 2','Court Room 3','Magistrate Chamber','Open Court'] as $cr): ?>
                <option value="<?= $cr ?>"><?= $cr ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Presiding Judge</label>
              <select name="presiding_judge" class="form-select">
                <option value="">-- Select Judge --</option>
                <?php foreach ($judges as $j): ?>
                <option value="<?= $j['id'] ?>"><?= h($j['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Agenda / Purpose</label>
              <textarea name="agenda" class="form-control" rows="3" placeholder="What will be discussed or decided at this hearing?"><?= h($_POST['agenda']??'') ?></textarea>
            </div>
            <div class="col-12 d-flex gap-2 mt-2">
              <button type="submit" class="btn btn-gold flex-fill"><i class="fas fa-calendar-check me-2"></i>Schedule Hearing</button>
              <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
