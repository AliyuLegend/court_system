<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin','registrar','lawyer','public'], '../dashboard.php');

$role = $_SESSION['user_role'];
$uid  = $_SESSION['user_id'];
$page_title = 'File New Case';
$base_path = '../';
$errors = [];
$judges = get_judges($conn);
$registrars = get_registrars($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please reload.';
    } else {
        $d = [
            'case_title'       => trim($_POST['case_title'] ?? ''),
            'case_type'        => $_POST['case_type'] ?? '',
            'plaintiff_name'   => trim($_POST['plaintiff_name'] ?? ''),
            'plaintiff_address'=> trim($_POST['plaintiff_address'] ?? ''),
            'plaintiff_phone'  => trim($_POST['plaintiff_phone'] ?? ''),
            'plaintiff_email'  => trim($_POST['plaintiff_email'] ?? ''),
            'defendant_name'   => trim($_POST['defendant_name'] ?? ''),
            'defendant_address'=> trim($_POST['defendant_address'] ?? ''),
            'defendant_phone'  => trim($_POST['defendant_phone'] ?? ''),
            'defendant_email'  => trim($_POST['defendant_email'] ?? ''),
            'description'      => trim($_POST['description'] ?? ''),
            'relief_sought'    => trim($_POST['relief_sought'] ?? ''),
            'priority'         => in_array($_POST['priority']??'', ['normal','urgent','high']) ? $_POST['priority'] : 'normal',
            'assigned_judge'   => intval($_POST['assigned_judge'] ?? 0),
            'assigned_registrar'=> intval($_POST['assigned_registrar'] ?? 0),
        ];

        // Validation
        if (empty($d['case_title']))      $errors[] = 'Case title is required.';
        if (empty($d['case_type']))       $errors[] = 'Case type is required.';
        if (empty($d['plaintiff_name']))  $errors[] = 'Plaintiff name is required.';
        if (empty($d['defendant_name'])) $errors[] = 'Defendant name is required.';
        if (empty($d['description']))    $errors[] = 'Case description is required.';

        if (empty($errors)) {
            $case_number = generate_case_number($conn);
            $filing_fee  = get_filing_fee($d['case_type'], $conn);
            $assigned_judge = $d['assigned_judge'] ?: null;
            $assigned_registrar = $d['assigned_registrar'] ?: null;
            $stmt = $conn->prepare("INSERT INTO cases (case_number,case_title,case_type,plaintiff_name,plaintiff_address,plaintiff_phone,plaintiff_email,defendant_name,defendant_address,defendant_phone,defendant_email,description,relief_sought,priority,filed_by,assigned_judge,assigned_registrar,filing_fee) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("ssssssssssssssiiid",
                $case_number,$d['case_title'],$d['case_type'],
                $d['plaintiff_name'],$d['plaintiff_address'],$d['plaintiff_phone'],$d['plaintiff_email'],
                $d['defendant_name'],$d['defendant_address'],$d['defendant_phone'],$d['defendant_email'],
                $d['description'],$d['relief_sought'],$d['priority'],
                $uid, $assigned_judge, $assigned_registrar, $filing_fee
            );
            if ($stmt->execute()) {
                $case_id = $conn->insert_id;
                add_case_update($case_id, "Case filed by " . $_SESSION['user_name'] . ". Case number assigned: $case_number", 'Filing', $uid, $conn);
                // Notify admin/registrar
                notify_all_by_role('registrar', 'New Case Filed', "Case $case_number has been filed and requires review.", "cases/view.php?id=$case_id", 'info', $conn);
                if ($d['assigned_judge']) add_notification($d['assigned_judge'], 'Case Assigned To You', "Case $case_number has been assigned to you.", "cases/view.php?id=$case_id", 'info', $conn);
                $_SESSION['success'] = "Case filed successfully! Case Number: $case_number. Filing fee: " . format_money($filing_fee);
                header("Location: view.php?id=$case_id");
                exit;
            } else {
                $errors[] = 'Failed to file case. Please try again.';
            }
        }
    }
}

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div>
      <h1 class="page-title"><i class="fas fa-file-alt me-2"></i>File New Case</h1>
      <p class="page-sub">Complete the form below to file a new court case</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Back to Cases</a>
  </div>

  <?php if ($errors): ?>
  <div class="alert alert-danger"><strong>Please fix the following errors:</strong><ul class="mt-2 mb-0"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>

  <form method="POST" action="file.php">
    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
    <div class="row g-4">

      <!-- Case Information -->
      <div class="col-lg-8">
        <div class="content-card mb-4">
          <div class="card-header-custom">
            <h5 class="card-title-custom"><i class="fas fa-info-circle me-2"></i>Case Information</h5>
          </div>
          <div class="row g-3 p-3">
            <div class="col-12">
              <label class="form-label">Case Title <span class="text-danger">*</span></label>
              <input type="text" name="case_title" class="form-control" value="<?= h($_POST['case_title'] ?? '') ?>" placeholder="e.g. Ibrahim Musa v. Ahmed Sule (Land Dispute)" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Case Type <span class="text-danger">*</span></label>
              <select name="case_type" class="form-select" id="caseTypeSelect" onchange="updateFee()" required>
                <option value="">-- Select Case Type --</option>
                <?php foreach (['civil'=>'Civil','criminal'=>'Criminal','family'=>'Family','commercial'=>'Commercial','land'=>'Land/Property','other'=>'Other'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= ($_POST['case_type']??'')===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Priority Level</label>
              <select name="priority" class="form-select">
                <option value="normal">Normal</option>
                <option value="urgent">Urgent</option>
                <option value="high">High Priority</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Case Description / Facts <span class="text-danger">*</span></label>
              <textarea name="description" class="form-control" rows="5" placeholder="Describe the facts and circumstances of the case..." required><?= h($_POST['description'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label">Relief / Remedy Sought</label>
              <textarea name="relief_sought" class="form-control" rows="3" placeholder="What remedy or relief are you seeking from the court?"><?= h($_POST['relief_sought'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- Plaintiff -->
        <div class="content-card mb-4">
          <div class="card-header-custom">
            <h5 class="card-title-custom"><i class="fas fa-user me-2"></i>Plaintiff Information</h5>
          </div>
          <div class="row g-3 p-3">
            <div class="col-md-6">
              <label class="form-label">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="plaintiff_name" class="form-control" value="<?= h($_POST['plaintiff_name'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone Number</label>
              <input type="tel" name="plaintiff_phone" class="form-control" value="<?= h($_POST['plaintiff_phone'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address</label>
              <input type="email" name="plaintiff_email" class="form-control" value="<?= h($_POST['plaintiff_email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Address</label>
              <textarea name="plaintiff_address" class="form-control" rows="2"><?= h($_POST['plaintiff_address'] ?? '') ?></textarea>
            </div>
          </div>
        </div>

        <!-- Defendant -->
        <div class="content-card mb-4">
          <div class="card-header-custom">
            <h5 class="card-title-custom"><i class="fas fa-user-slash me-2"></i>Defendant Information</h5>
          </div>
          <div class="row g-3 p-3">
            <div class="col-md-6">
              <label class="form-label">Full Name <span class="text-danger">*</span></label>
              <input type="text" name="defendant_name" class="form-control" value="<?= h($_POST['defendant_name'] ?? '') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone Number</label>
              <input type="tel" name="defendant_phone" class="form-control" value="<?= h($_POST['defendant_phone'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address</label>
              <input type="email" name="defendant_email" class="form-control" value="<?= h($_POST['defendant_email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Address</label>
              <textarea name="defendant_address" class="form-control" rows="2"><?= h($_POST['defendant_address'] ?? '') ?></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- Sidebar -->
      <div class="col-lg-4">
        <div class="content-card mb-4 sticky-top" style="top:80px">
          <div class="card-header-custom">
            <h5 class="card-title-custom"><i class="fas fa-cog me-2"></i>Case Assignment & Fees</h5>
          </div>
          <div class="p-3">
            <?php if (in_array($role, ['admin','registrar'])): ?>
            <div class="mb-3">
              <label class="form-label">Assign Judge</label>
              <select name="assigned_judge" class="form-select">
                <option value="">-- Assign Later --</option>
                <?php foreach ($judges as $j): ?>
                <option value="<?= $j['id'] ?>"><?= h($j['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Assign Registrar</label>
              <select name="assigned_registrar" class="form-select">
                <option value="">-- Assign Later --</option>
                <?php foreach ($registrars as $r): ?>
                <option value="<?= $r['id'] ?>"><?= h($r['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php endif; ?>
            <div class="fee-display mb-4">
              <div class="fee-label">Applicable Filing Fee</div>
              <div class="fee-amount" id="feeDisplay">Select case type</div>
              <small class="text-muted">Fee is calculated based on case type</small>
            </div>
            <div class="alert alert-info small">
              <i class="fas fa-info-circle me-2"></i>
              Filing fees must be paid at the court registry or via bank transfer. A receipt will be issued upon confirmation.
            </div>
            <button type="submit" class="btn btn-gold w-100 btn-lg">
              <i class="fas fa-paper-plane me-2"></i>File Case Now
            </button>
            <a href="index.php" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>
<script>
const fees = {
  civil: '₦5,000.00', criminal: '₦3,000.00', family: '₦2,000.00',
  commercial: '₦10,000.00', land: '₦7,500.00', other: '₦2,500.00'
};
function updateFee() {
  var t = document.getElementById('caseTypeSelect').value;
  document.getElementById('feeDisplay').textContent = fees[t] || 'Select case type';
}
</script>
<?php include '../includes/footer.php'; ?>
