<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin','registrar'], '../dashboard.php');
$role = $_SESSION['user_role'];
$uid  = $_SESSION['user_id'];
$page_title = 'Payments';
$base_path  = '../';

$status = $_GET['status'] ?? '';
$per_page = 10; $page = max(1,intval($_GET['page']??1)); $offset = ($page-1)*$per_page;

$where = []; $params = []; $types = '';
if ($status) { $where[] = "p.status=?"; $params[] = $status; $types .= 's'; }
$ws = $where ? 'WHERE '.implode(' AND ',$where) : '';

$cnt = $conn->prepare("SELECT COUNT(*) cnt FROM payments p $ws");
if ($params) $cnt->bind_param($types,...$params);
$cnt->execute(); $total = $cnt->get_result()->fetch_assoc()['cnt'];
$pages = ceil($total/$per_page);

$sql = "SELECT p.*, c.case_number, c.case_title, u.full_name processor FROM payments p JOIN cases c ON p.case_id=c.id LEFT JOIN users u ON p.processed_by=u.id $ws ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$fp = array_merge($params,[$per_page,$offset]); $ft = $types.'ii';
$stmt = $conn->prepare($sql); $stmt->bind_param($ft,...$fp); $stmt->execute();
$payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$total_confirmed = $conn->query("SELECT SUM(amount) s FROM payments WHERE status='confirmed'")->fetch_assoc()['s'] ?? 0;
$total_pending   = $conn->query("SELECT SUM(amount) s FROM payments WHERE status='pending'")->fetch_assoc()['s'] ?? 0;

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-money-bill me-2"></i>Payment Records</h1><p class="page-sub">Manage court filing fees and payments</p></div>
    <a href="add.php" class="btn btn-gold"><i class="fas fa-plus me-2"></i>Record Payment</a>
  </div>
  <?= flash_message() ?>
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="stat-widget stat-success"><div class="sw-icon"><i class="fas fa-check-circle"></i></div><div class="sw-body"><div class="sw-number"><?= format_money($total_confirmed) ?></div><div class="sw-label">Total Confirmed</div></div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-widget stat-warning"><div class="sw-icon"><i class="fas fa-clock"></i></div><div class="sw-body"><div class="sw-number"><?= format_money($total_pending) ?></div><div class="sw-label">Pending Payments</div></div></div>
    </div>
  </div>
  <div class="filter-bar mb-4">
    <form method="GET" class="d-flex gap-2 align-items-center">
      <select name="status" class="form-select" style="width:200px">
        <option value="">All Statuses</option>
        <?php foreach (['pending','confirmed','rejected'] as $s): ?>
        <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Filter</button>
      <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-times"></i></a>
    </form>
  </div>
  <div class="content-card">
    <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-list me-2"></i><?= number_format($total) ?> Payment Record<?= $total!=1?'s':'' ?></h5></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead><tr><th>Receipt No.</th><th>Case</th><th>Payer</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (empty($payments)): ?>
          <tr><td colspan="8" class="text-center py-5 text-muted"><i class="fas fa-receipt fa-3x d-block mb-3"></i>No payment records found.</td></tr>
          <?php else: foreach ($payments as $p): ?>
          <tr>
            <td class="fw-600 text-primary"><?= h($p['receipt_number']) ?></td>
            <td><a href="../cases/view.php?id=<?= $p['case_id'] ?>" class="case-link"><?= h($p['case_number']) ?></a></td>
            <td><?= h($p['payer_name']) ?></td>
            <td class="fw-600"><?= format_money($p['amount']) ?></td>
            <td><?= ucfirst(str_replace('_',' ',$p['payment_method'])) ?></td>
            <td><?= format_date($p['payment_date']) ?></td>
            <td><?= status_badge($p['status']) ?></td>
            <td><div class="d-flex gap-1">
              <a href="receipt.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Receipt"><i class="fas fa-receipt"></i></a>
              <?php if ($p['status']==='pending'): ?>
              <a href="confirm.php?id=<?= $p['id'] ?>&action=confirm&csrf=<?= generate_csrf_token() ?>" class="btn btn-sm btn-outline-success" onclick="return confirm('Confirm this payment?')" title="Confirm"><i class="fas fa-check"></i></a>
              <a href="confirm.php?id=<?= $p['id'] ?>&action=reject&csrf=<?= generate_csrf_token() ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Reject this payment?')" title="Reject"><i class="fas fa-times"></i></a>
              <?php endif; ?>
            </div></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages>1): ?>
    <div class="d-flex justify-content-center mt-3"><nav><ul class="pagination">
      <?php for ($p=1;$p<=$pages;$p++): ?><li class="page-item <?= $p==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $p ?>&status=<?= urlencode($status) ?>"><?= $p ?></a></li><?php endfor; ?>
    </ul></nav></div>
    <?php endif; ?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
