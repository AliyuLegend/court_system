<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_login('../login.php');

$id   = intval($_GET['id'] ?? 0);
$role = $_SESSION['user_role'];
$uid  = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT c.*,
    u1.full_name AS filer_name, u1.email AS filer_email, u1.phone AS filer_phone,
    u2.full_name AS judge_name,
    u3.full_name AS registrar_name
    FROM cases c
    LEFT JOIN users u1 ON c.filed_by       = u1.id
    LEFT JOIN users u2 ON c.assigned_judge = u2.id
    LEFT JOIN users u3 ON c.assigned_registrar = u3.id
    WHERE c.id = ?");
$stmt->bind_param("i",$id); $stmt->execute();
$case = $stmt->get_result()->fetch_assoc();
if (!$case) { $_SESSION['error']='Case not found.'; header('Location: index.php'); exit; }

// Sync fee status with confirmed payments
$fee_paid = (bool) $case['fee_paid'];
if (!$fee_paid) {
    $pay_check = $conn->prepare("SELECT COUNT(*) AS c FROM payments WHERE case_id = ? AND status = 'confirmed'");
    $pay_check->bind_param("i", $id);
    $pay_check->execute();
    $confirmed_count = intval($pay_check->get_result()->fetch_assoc()['c']);
    if ($confirmed_count > 0) {
        $fee_paid = true;
        $update_case = $conn->prepare("UPDATE cases SET fee_paid = 1 WHERE id = ?");
        $update_case->bind_param("i", $id);
        $update_case->execute();
    }
}

// Access control – lawyers/public only see their own
if (in_array($role,['lawyer','public']) && $case['filed_by'] != $uid) {
    $_SESSION['error']='Access denied.'; header('Location: index.php'); exit;
}

// Documents
$docs = $conn->prepare("SELECT d.*, u.full_name uploader FROM case_documents d LEFT JOIN users u ON d.uploaded_by=u.id WHERE d.case_id=? ORDER BY d.created_at DESC");
$docs->bind_param("i",$id); $docs->execute();
$documents = $docs->get_result()->fetch_all(MYSQLI_ASSOC);

// Hearings
$hstmt = $conn->prepare("SELECT h.*, u.full_name judge_name FROM hearings h LEFT JOIN users u ON h.presiding_judge=u.id WHERE h.case_id=? ORDER BY h.hearing_date DESC");
$hstmt->bind_param("i",$id); $hstmt->execute();
$hearings = $hstmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Payments
$pstmt = $conn->prepare("SELECT p.*, u.full_name processor FROM payments p LEFT JOIN users u ON p.processed_by=u.id WHERE p.case_id=? ORDER BY p.created_at DESC");
$pstmt->bind_param("i",$id); $pstmt->execute();
$payments = $pstmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Case Timeline
$tstmt = $conn->prepare("SELECT cu.*, u.full_name updater FROM case_updates cu LEFT JOIN users u ON cu.updated_by=u.id WHERE cu.case_id=? ORDER BY cu.created_at DESC");
$tstmt->bind_param("i",$id); $tstmt->execute();
$timeline = $tstmt->get_result()->fetch_all(MYSQLI_ASSOC);

$page_title = $case['case_number'];
$base_path  = '../';
include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div>
      <h1 class="page-title"><i class="fas fa-folder me-2"></i><?= h($case['case_number']) ?></h1>
      <p class="page-sub"><?= h($case['case_title']) ?></p>
    </div>
    <div class="d-flex gap-2">
      <?php if (can_edit_case($role)): ?>
      <a href="edit.php?id=<?= $id ?>" class="btn btn-warning"><i class="fas fa-edit me-1"></i>Edit Case</a>
      <?php endif; ?>
      <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
  </div>

  <?= flash_message() ?>

  <!-- Status Bar -->
  <div class="case-status-bar mb-4">
    <?php foreach (['filed','pending','active','hearing','judgement','closed'] as $i => $st): 
      $active = $case['status'] === $st;
      $past   = array_search($case['status'], ['filed','pending','active','hearing','judgement','closed']) > $i;
    ?>
    <div class="cs-step <?= $active?'cs-active':($past?'cs-done':'') ?>">
      <div class="cs-dot"></div>
      <div class="cs-label"><?= ucfirst($st) ?></div>
    </div>
    <?php if ($i < 5): ?><div class="cs-line <?= $past?'cs-line-done':'' ?>"></div><?php endif; ?>
    <?php endforeach; ?>
  </div>

  <div class="row g-4">
    <!-- Left Column -->
    <div class="col-lg-8">

      <!-- Case Details -->
      <div class="content-card mb-4">
        <div class="card-header-custom">
          <h5 class="card-title-custom"><i class="fas fa-info-circle me-2"></i>Case Details</h5>
          <div class="d-flex gap-2"><?= status_badge($case['status']) ?> <?= priority_badge($case['priority']) ?></div>
        </div>
        <div class="p-4">
          <div class="row g-3">
            <div class="col-md-6"><div class="detail-item"><span class="di-label">Case Number</span><span class="di-value fw-bold text-primary"><?= h($case['case_number']) ?></span></div></div>
            <div class="col-md-6"><div class="detail-item"><span class="di-label">Case Type</span><span class="di-value"><span class="badge bg-secondary"><?= ucfirst($case['case_type']) ?></span></span></div></div>
            <div class="col-md-6"><div class="detail-item"><span class="di-label">Date Filed</span><span class="di-value"><?= format_date($case['created_at']) ?></span></div></div>
            <div class="col-md-6"><div class="detail-item"><span class="di-label">Last Updated</span><span class="di-value"><?= format_date($case['updated_at']) ?></span></div></div>
            <div class="col-12"><div class="detail-item"><span class="di-label">Description / Facts</span><span class="di-value"><?= nl2br(h($case['description'])) ?></span></div></div>
            <?php if ($case['relief_sought']): ?>
            <div class="col-12"><div class="detail-item"><span class="di-label">Relief Sought</span><span class="di-value"><?= nl2br(h($case['relief_sought'])) ?></span></div></div>
            <?php endif; ?>
            <?php if ($case['court_verdict']): ?>
            <div class="col-12">
              <div class="alert alert-dark mt-2">
                <strong><i class="fas fa-gavel me-2"></i>Court Verdict</strong>
                <p class="mb-0 mt-2"><?= nl2br(h($case['court_verdict'])) ?></p>
                <?php if ($case['verdict_date']): ?><small class="text-muted">Verdict Date: <?= format_date($case['verdict_date']) ?></small><?php endif; ?>
              </div>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Parties -->
      <div class="content-card mb-4">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-users me-2"></i>Parties to the Case</h5></div>
        <div class="row g-0">
          <div class="col-md-6 party-col party-plaintiff">
            <div class="party-header"><i class="fas fa-user me-2"></i>PLAINTIFF</div>
            <div class="party-body">
              <div class="party-name"><?= h($case['plaintiff_name']) ?></div>
              <?php if ($case['plaintiff_phone']): ?><div class="party-info"><i class="fas fa-phone me-2"></i><?= h($case['plaintiff_phone']) ?></div><?php endif; ?>
              <?php if ($case['plaintiff_email']): ?><div class="party-info"><i class="fas fa-envelope me-2"></i><?= h($case['plaintiff_email']) ?></div><?php endif; ?>
              <?php if ($case['plaintiff_address']): ?><div class="party-info"><i class="fas fa-map-marker-alt me-2"></i><?= h($case['plaintiff_address']) ?></div><?php endif; ?>
            </div>
          </div>
          <div class="col-md-6 party-col party-defendant">
            <div class="party-header"><i class="fas fa-user-slash me-2"></i>DEFENDANT</div>
            <div class="party-body">
              <div class="party-name"><?= h($case['defendant_name']) ?></div>
              <?php if ($case['defendant_phone']): ?><div class="party-info"><i class="fas fa-phone me-2"></i><?= h($case['defendant_phone']) ?></div><?php endif; ?>
              <?php if ($case['defendant_email']): ?><div class="party-info"><i class="fas fa-envelope me-2"></i><?= h($case['defendant_email']) ?></div><?php endif; ?>
              <?php if ($case['defendant_address']): ?><div class="party-info"><i class="fas fa-map-marker-alt me-2"></i><?= h($case['defendant_address']) ?></div><?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Hearings -->
      <div class="content-card mb-4">
        <div class="card-header-custom">
          <h5 class="card-title-custom"><i class="fas fa-gavel me-2"></i>Hearing Schedule</h5>
          <?php if (can_manage_hearings($role)): ?>
          <a href="../hearings/schedule.php?case_id=<?= $id ?>" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1"></i>Schedule</a>
          <?php endif; ?>
        </div>
        <?php if (empty($hearings)): ?>
        <div class="text-center py-4 text-muted"><i class="fas fa-calendar-times fa-2x d-block mb-2"></i>No hearings scheduled yet.</div>
        <?php else: ?>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead><tr><th>Date</th><th>Time</th><th>Type</th><th>Courtroom</th><th>Judge</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($hearings as $h): ?>
              <tr>
                <td><?= format_date($h['hearing_date']) ?></td>
                <td><?= format_time($h['hearing_time']) ?></td>
                <td><?= h($h['hearing_type']) ?></td>
                <td><?= h($h['courtroom']) ?></td>
                <td><?= h($h['judge_name'] ?? 'TBD') ?></td>
                <td><?= status_badge($h['status']) ?></td>
                <td><a href="../hearings/view.php?id=<?= $h['id'] ?>" class="btn btn-sm btn-outline-info"><i class="fas fa-eye"></i></a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>

      <!-- Documents -->
      <div class="content-card mb-4">
        <div class="card-header-custom">
          <h5 class="card-title-custom"><i class="fas fa-file-alt me-2"></i>Case Documents</h5>
          <a href="../documents/upload.php?case_id=<?= $id ?>" class="btn btn-sm btn-success"><i class="fas fa-upload me-1"></i>Upload</a>
        </div>
        <?php if (empty($documents)): ?>
        <div class="text-center py-4 text-muted"><i class="fas fa-file-times fa-2x d-block mb-2"></i>No documents uploaded yet.</div>
        <?php else: ?>
        <div class="p-3">
          <div class="row g-3">
            <?php foreach ($documents as $doc): 
              $ext = strtolower(pathinfo($doc['file_path'], PATHINFO_EXTENSION));
              $icons = ['pdf'=>'fa-file-pdf text-danger','doc'=>'fa-file-word text-primary','docx'=>'fa-file-word text-primary','jpg'=>'fa-file-image text-success','jpeg'=>'fa-file-image text-success','png'=>'fa-file-image text-success'];
              $icon = $icons[$ext] ?? 'fa-file text-secondary';
            ?>
            <div class="col-md-6">
              <div class="doc-card">
                <div class="doc-icon"><i class="fas <?= $icon ?>"></i></div>
                <div class="doc-info">
                  <div class="doc-name"><?= h($doc['document_name']) ?></div>
                  <div class="doc-meta"><?= h($doc['uploader'] ?? 'Unknown') ?> &middot; <?= format_date($doc['created_at']) ?></div>
                  <?php if ($doc['file_size']): ?><div class="doc-meta"><?= round($doc['file_size']/1024, 1) ?> KB</div><?php endif; ?>
                </div>
                <a href="../documents/download.php?id=<?= $doc['id'] ?>" class="btn btn-sm btn-outline-primary ms-auto"><i class="fas fa-download"></i></a>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Payments -->
      <div class="content-card mb-4">
        <div class="card-header-custom">
          <h5 class="card-title-custom"><i class="fas fa-money-bill me-2"></i>Payments</h5>
          <?php if (can_process_payments($role)): ?>
          <a href="../payments/add.php?case_id=<?= $id ?>" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>Add Payment</a>
          <?php endif; ?>
        </div>
        <div class="p-3">
          <div class="fee-summary mb-3">
            <span>Filing Fee: <strong><?= format_money($case['filing_fee']) ?></strong></span>
            <span class="ms-3"><?= $fee_paid ? '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Fee Paid</span>' : '<span class="badge bg-warning text-dark">Fee Pending</span>' ?></span>
          </div>
          <?php if (empty($payments)): ?>
          <div class="text-center py-3 text-muted"><i class="fas fa-receipt fa-2x d-block mb-2"></i>No payment records.</div>
          <?php else: ?>
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead><tr><th>Receipt</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($payments as $p): ?>
                <tr>
                  <td class="fw-600"><?= h($p['receipt_number']) ?></td>
                  <td><?= format_money($p['amount']) ?></td>
                  <td><?= ucfirst(str_replace('_',' ',$p['payment_method'])) ?></td>
                  <td><?= format_date($p['payment_date']) ?></td>
                  <td><?= status_badge($p['status']) ?></td>
                  <td><a href="../payments/receipt.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-receipt"></i></a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Right Column -->
    <div class="col-lg-4">
      <!-- Assignment Card -->
      <div class="content-card mb-4">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-user-tie me-2"></i>Court Officials</h5></div>
        <div class="p-3">
          <div class="official-item"><div class="oi-role">Judge</div><div class="oi-name"><?= h($case['judge_name'] ?? 'Not Assigned') ?></div></div>
          <div class="official-item"><div class="oi-role">Registrar</div><div class="oi-name"><?= h($case['registrar_name'] ?? 'Not Assigned') ?></div></div>
          <div class="official-item"><div class="oi-role">Filed By</div><div class="oi-name"><?= h($case['filer_name'] ?? 'Unknown') ?></div></div>
        </div>
      </div>

      <!-- Update Status (admin/registrar/judge) -->
      <?php if (can_edit_case($role) || $role === 'judge'): ?>
      <div class="content-card mb-4">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-sync me-2"></i>Update Status</h5></div>
        <div class="p-3">
          <form method="POST" action="update_status.php">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <input type="hidden" name="case_id" value="<?= $id ?>">
            <div class="mb-3">
              <select name="status" class="form-select">
                <?php foreach (['filed','pending','active','hearing','judgement','closed','dismissed','appealed'] as $st): ?>
                <option value="<?= $st ?>" <?= $case['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <textarea name="note" class="form-control" rows="3" placeholder="Note about this status change..."></textarea>
            </div>
            <?php if (can_edit_case($role)): ?>
            <div class="mb-3" id="verdictDiv">
              <label class="form-label">Verdict (if Judgement)</label>
              <textarea name="verdict" class="form-control" rows="3" placeholder="Court verdict/ruling..."><?= h($case['court_verdict']) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Verdict Date</label>
              <input type="date" name="verdict_date" class="form-control" value="<?= $case['verdict_date'] ?>">
            </div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-2"></i>Update Status</button>
          </form>
        </div>
      </div>
      <?php endif; ?>

      <!-- Case Timeline -->
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-history me-2"></i>Case Timeline</h5></div>
        <div class="timeline p-3">
          <?php if (empty($timeline)): ?>
          <div class="text-center text-muted py-3">No activity yet.</div>
          <?php else: foreach ($timeline as $t): ?>
          <div class="timeline-item">
            <div class="tl-dot"></div>
            <div class="tl-content">
              <div class="tl-type"><?= h($t['update_type']) ?></div>
              <div class="tl-text"><?= h($t['update_text']) ?></div>
              <div class="tl-meta"><?= h($t['updater'] ?? 'System') ?> &middot; <?= format_datetime($t['created_at']) ?></div>
            </div>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
