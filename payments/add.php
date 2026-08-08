<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin','registrar'], '../dashboard.php');
$role    = $_SESSION['user_role'];
$uid     = $_SESSION['user_id'];
$errors  = [];
$case_id = intval($_GET['case_id']??0);
$page_title = 'Record Payment';
$base_path  = '../';

// Load cases
$cases_q = $conn->query("SELECT id, case_number, case_title, filing_fee FROM cases WHERE fee_paid=0 ORDER BY case_number");
$all_cases = $cases_q->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf_token($_POST['csrf_token']??'')) { $errors[]='Invalid token.'; }
    else {
        $d = [
            'case_id'       => intval($_POST['case_id']??0),
            'payer_name'    => trim($_POST['payer_name']??''),
            'amount'        => floatval($_POST['amount']??0),
            'payment_date'  => $_POST['payment_date']??date('Y-m-d'),
            'payment_method'=> $_POST['payment_method']??'cash',
            'bank_name'     => trim($_POST['bank_name']??''),
            'transaction_ref'=> trim($_POST['transaction_ref']??''),
            'description'   => trim($_POST['description']??''),
        ];
        if (!$d['case_id'])   $errors[]='Please select a case.';
        if ($d['amount']<=0)  $errors[]='Amount must be greater than zero.';
        if (empty($d['payer_name'])) $errors[]='Payer name is required.';
        if (empty($errors)) {
            $receipt = generate_receipt_number();
            $stmt = $conn->prepare("INSERT INTO payments (case_id,payer_name,amount,payment_date,payment_method,receipt_number,bank_name,transaction_ref,description,status,processed_by) VALUES (?,?,?,?,?,?,?,?,?,'pending',?)");
            $stmt->bind_param("isdssssssi", $d['case_id'],$d['payer_name'],$d['amount'],$d['payment_date'],$d['payment_method'],$receipt,$d['bank_name'],$d['transaction_ref'],$d['description'],$uid);
            if ($stmt->execute()) {
                $pid = $conn->insert_id;
                // Get case info
                $cs = $conn->prepare("SELECT case_number, filed_by FROM cases WHERE id=?");
                $cs->bind_param("i",$d['case_id']); $cs->execute();
                $cinfo = $cs->get_result()->fetch_assoc();
                add_case_update($d['case_id'], "Payment of ".format_money($d['amount'])." recorded by ".$_SESSION['user_name'].". Receipt: $receipt", 'Payment', $uid, $conn);
                if ($cinfo['filed_by']) add_notification($cinfo['filed_by'],'Payment Recorded',"A payment of ".format_money($d['amount'])." has been recorded for case {$cinfo['case_number']}. Receipt: $receipt.","cases/view.php?id={$d['case_id']}",'success',$conn);
                $_SESSION['success'] = "Payment recorded. Receipt: $receipt. Awaiting confirmation.";
                header("Location: receipt.php?id=$pid"); exit;
            } else { $errors[]='Failed to record payment.'; }
        }
    }
}

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-plus-circle me-2"></i>Record Payment</h1><p class="page-sub">Record a court filing fee payment</p></div>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
  </div>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-receipt me-2"></i>Payment Details</h5></div>
        <form method="POST" class="p-4">
          <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Case <span class="text-danger">*</span></label>
              <select name="case_id" class="form-select" id="caseSelect" onchange="loadFee(this)" required>
                <option value="">-- Select Case --</option>
                <?php foreach ($all_cases as $c): ?>
                <option value="<?= $c['id'] ?>" data-fee="<?= $c['filing_fee'] ?>" <?= $case_id==$c['id']?'selected':'' ?>><?= h($c['case_number']) ?> — <?= h(mb_substr($c['case_title'],0,45)) ?></option>
                <?php endforeach; ?>
              </select>
              <small class="text-muted">Filing fee: <strong id="feeHint">—</strong></small></div>
            <div class="col-md-6"><label class="form-label">Payer Name <span class="text-danger">*</span></label><input type="text" name="payer_name" class="form-control" value="<?= h($_POST['payer_name']??'') ?>" required></div>
            <div class="col-md-6"><label class="form-label">Amount (₦) <span class="text-danger">*</span></label><input type="number" name="amount" class="form-control" step="0.01" min="0.01" value="<?= h($_POST['amount']??'') ?>" id="amtField" required></div>
            <div class="col-md-6"><label class="form-label">Payment Date</label><input type="date" name="payment_date" class="form-control" value="<?= h($_POST['payment_date']??date('Y-m-d')) ?>"></div>
            <div class="col-md-6"><label class="form-label">Payment Method</label><select name="payment_method" class="form-select">
              <?php foreach (['cash'=>'Cash','bank_transfer'=>'Bank Transfer','cheque'=>'Cheque','online'=>'Online'] as $v=>$l): ?>
              <option value="<?= $v ?>"><?= $l ?></option>
              <?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">Bank Name</label><input type="text" name="bank_name" class="form-control" value="<?= h($_POST['bank_name']??'') ?>" placeholder="e.g. First Bank"></div>
            <div class="col-md-6"><label class="form-label">Transaction Ref.</label><input type="text" name="transaction_ref" class="form-control" value="<?= h($_POST['transaction_ref']??'') ?>"></div>
            <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2"><?= h($_POST['description']??'') ?></textarea></div>
            <div class="col-12 d-flex gap-2 mt-2">
              <button type="submit" class="btn btn-gold flex-fill"><i class="fas fa-save me-2"></i>Record Payment</button>
              <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
function loadFee(sel) {
  var opt = sel.options[sel.selectedIndex];
  var fee = opt.getAttribute('data-fee');
  document.getElementById('feeHint').textContent = fee ? '₦' + parseFloat(fee).toLocaleString('en-NG',{minimumFractionDigits:2}) : '—';
  document.getElementById('amtField').value = fee || '';
}
<?php if ($case_id): ?>
window.onload = function() { loadFee(document.getElementById('caseSelect')); }
<?php endif; ?>
</script>
<?php include '../includes/footer.php'; ?>
