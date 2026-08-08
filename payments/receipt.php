<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_login('../login.php');
$id   = intval($_GET['id']??0);
$role = $_SESSION['user_role'];
$uid  = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT p.*, c.case_number, c.case_title, c.case_type, c.plaintiff_name, c.defendant_name, c.filed_by, u.full_name processor FROM payments p JOIN cases c ON p.case_id=c.id LEFT JOIN users u ON p.processed_by=u.id WHERE p.id=?");
$stmt->bind_param("i",$id); $stmt->execute();
$pay = $stmt->get_result()->fetch_assoc();
if (!$pay) { $_SESSION['error']='Record not found.'; header('Location: index.php'); exit; }
if (in_array($role,['lawyer','public']) && $pay['filed_by']!=$uid) { die('Access denied.'); }
$page_title = 'Receipt';
$base_path  = '../';
include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-receipt me-2"></i>Payment Receipt</h1></div>
    <div class="d-flex gap-2">
      <button onclick="window.print()" class="btn btn-outline-dark"><i class="fas fa-print me-2"></i>Print</button>
      <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
  </div>
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="receipt-card" id="receiptPrint">
        <div class="receipt-header">
          <div class="receipt-logo"><i class="fas fa-balance-scale fa-3x"></i></div>
          <h4><?= COURT_NAME ?></h4>
          <p>Lafia, Nasarawa State, Nigeria</p>
          <h5 class="mt-3">OFFICIAL PAYMENT RECEIPT</h5>
        </div>
        <div class="receipt-body">
          <div class="receipt-grid">
            <div class="rg-item"><span class="rg-label">Receipt No.</span><span class="rg-value fw-bold text-primary"><?= h($pay['receipt_number']) ?></span></div>
            <div class="rg-item"><span class="rg-label">Date</span><span class="rg-value"><?= format_date($pay['payment_date']) ?></span></div>
            <div class="rg-item"><span class="rg-label">Case Number</span><span class="rg-value"><?= h($pay['case_number']) ?></span></div>
            <div class="rg-item"><span class="rg-label">Case Type</span><span class="rg-value"><?= ucfirst($pay['case_type']) ?></span></div>
            <div class="rg-item"><span class="rg-label">Plaintiff</span><span class="rg-value"><?= h($pay['plaintiff_name']) ?></span></div>
            <div class="rg-item"><span class="rg-label">Defendant</span><span class="rg-value"><?= h($pay['defendant_name']) ?></span></div>
            <div class="rg-item"><span class="rg-label">Payer Name</span><span class="rg-value"><?= h($pay['payer_name']) ?></span></div>
            <div class="rg-item"><span class="rg-label">Payment Method</span><span class="rg-value"><?= ucfirst(str_replace('_',' ',$pay['payment_method'])) ?></span></div>
            <?php if ($pay['bank_name']): ?><div class="rg-item"><span class="rg-label">Bank</span><span class="rg-value"><?= h($pay['bank_name']) ?></span></div><?php endif; ?>
            <?php if ($pay['transaction_ref']): ?><div class="rg-item"><span class="rg-label">Transaction Ref.</span><span class="rg-value"><?= h($pay['transaction_ref']) ?></span></div><?php endif; ?>
          </div>
          <div class="receipt-amount">
            <div class="ra-label">AMOUNT PAID</div>
            <div class="ra-value"><?= format_money($pay['amount']) ?></div>
          </div>
          <div class="receipt-status mt-3 text-center">
            <?= status_badge($pay['status']) ?>
            <?php if ($pay['processor']): ?><div class="small text-muted mt-2">Processed by: <?= h($pay['processor']) ?></div><?php endif; ?>
          </div>
        </div>
        <div class="receipt-footer">
          <p>This is an official receipt from the Magistrate Court Lafia.</p>
          <p class="mb-0">Generated: <?= format_datetime(date('Y-m-d H:i:s')) ?></p>
        </div>
      </div>
    </div>
  </div>
</div>
<style>@media print { nav, footer, .page-header, .btn { display: none !important; } .receipt-card { border: none !important; box-shadow: none !important; } }</style>
<?php include '../includes/footer.php'; ?>
