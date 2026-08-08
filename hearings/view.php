<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_login('../login.php');
$id   = intval($_GET['id']??0);
$role = $_SESSION['user_role'];
$uid  = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT h.*, c.case_number, c.case_title, c.id case_db_id, c.filed_by,
    u.full_name judge_name, u2.full_name created_by_name
    FROM hearings h JOIN cases c ON h.case_id=c.id
    LEFT JOIN users u ON h.presiding_judge=u.id
    LEFT JOIN users u2 ON h.created_by=u2.id
    WHERE h.id=?");
$stmt->bind_param("i",$id); $stmt->execute();
$hearing = $stmt->get_result()->fetch_assoc();
if (!$hearing) { $_SESSION['error']='Hearing not found.'; header('Location: index.php'); exit; }
if (in_array($role,['lawyer','public']) && $hearing['filed_by']!=$uid) {
    $_SESSION['error']='Access denied.'; header('Location: index.php'); exit;
}
$page_title = 'Hearing Details';
$base_path  = '../';
include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-gavel me-2"></i>Hearing Details</h1><p class="page-sub"><?= h($hearing['case_number']) ?> — <?= h($hearing['case_title']) ?></p></div>
    <div class="d-flex gap-2">
      <?php if (can_manage_hearings($role)): ?><a href="edit.php?id=<?= $id ?>" class="btn btn-warning"><i class="fas fa-edit me-1"></i>Edit</a><?php endif; ?>
      <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
  </div>
  <?= flash_message() ?>
  <div class="row g-4 justify-content-center">
    <div class="col-lg-8">
      <div class="content-card mb-4">
        <div class="card-header-custom">
          <h5 class="card-title-custom"><i class="fas fa-calendar-day me-2"></i>Hearing Information</h5>
          <?= status_badge($hearing['status']) ?>
        </div>
        <div class="p-4">
          <div class="hearing-detail-grid">
            <div class="hdg-item"><div class="hdg-label">Case Number</div><div class="hdg-value"><a href="../cases/view.php?id=<?= $hearing['case_db_id'] ?>"><?= h($hearing['case_number']) ?></a></div></div>
            <div class="hdg-item"><div class="hdg-label">Date</div><div class="hdg-value fw-bold text-primary"><?= format_date($hearing['hearing_date']) ?><?php if ($hearing['hearing_date']===date('Y-m-d')): ?> <span class="badge bg-warning text-dark">Today</span><?php endif; ?></div></div>
            <div class="hdg-item"><div class="hdg-label">Time</div><div class="hdg-value"><?= format_time($hearing['hearing_time']) ?></div></div>
            <div class="hdg-item"><div class="hdg-label">Type</div><div class="hdg-value"><?= h($hearing['hearing_type']) ?></div></div>
            <div class="hdg-item"><div class="hdg-label">Courtroom</div><div class="hdg-value"><?= h($hearing['courtroom']) ?></div></div>
            <div class="hdg-item"><div class="hdg-label">Presiding Judge</div><div class="hdg-value"><?= h($hearing['judge_name']??'TBD') ?></div></div>
          </div>
          <?php if ($hearing['agenda']): ?>
          <div class="mt-4"><h6 class="text-muted mb-2">Agenda</h6><p><?= nl2br(h($hearing['agenda'])) ?></p></div>
          <?php endif; ?>
          <?php if ($hearing['notes']): ?>
          <div class="mt-3"><h6 class="text-muted mb-2">Hearing Notes</h6><p><?= nl2br(h($hearing['notes'])) ?></p></div>
          <?php endif; ?>
          <?php if ($hearing['outcome']): ?>
          <div class="mt-3 alert alert-success"><h6 class="mb-2"><i class="fas fa-check-circle me-2"></i>Outcome / Decision</h6><p class="mb-0"><?= nl2br(h($hearing['outcome'])) ?></p></div>
          <?php endif; ?>
          <?php if ($hearing['next_hearing_date']): ?>
          <div class="mt-3 alert alert-info"><i class="fas fa-calendar-alt me-2"></i><strong>Next Hearing:</strong> <?= format_date($hearing['next_hearing_date']) ?></div>
          <?php endif; ?>
          <div class="mt-3 text-muted small">Scheduled by <?= h($hearing['created_by_name']??'System') ?></div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
