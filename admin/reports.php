<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin','registrar'], '../dashboard.php');
$page_title = 'Reports';
$base_path  = '../';

$year  = intval($_GET['year'] ?? date('Y'));
$month = intval($_GET['month'] ?? 0);

$date_where = $month ? "YEAR(created_at)=$year AND MONTH(created_at)=$month" : "YEAR(created_at)=$year";

$total_cases     = $conn->query("SELECT COUNT(*) c FROM cases WHERE $date_where")->fetch_assoc()['c'];
$civil_cases     = $conn->query("SELECT COUNT(*) c FROM cases WHERE case_type='civil' AND $date_where")->fetch_assoc()['c'];
$criminal_cases  = $conn->query("SELECT COUNT(*) c FROM cases WHERE case_type='criminal' AND $date_where")->fetch_assoc()['c'];
$closed_cases    = $conn->query("SELECT COUNT(*) c FROM cases WHERE status IN ('closed','judgement') AND $date_where")->fetch_assoc()['c'];
$total_hearings  = $conn->query("SELECT COUNT(*) c FROM hearings WHERE $date_where")->fetch_assoc()['c'];
$total_revenue   = $conn->query("SELECT COALESCE(SUM(amount),0) c FROM payments WHERE status='confirmed' AND YEAR(created_at)=$year")->fetch_assoc()['c'];
$pending_revenue = $conn->query("SELECT COALESCE(SUM(amount),0) c FROM payments WHERE status='pending'")->fetch_assoc()['c'];

$monthly_cases = [];
for ($m=1; $m<=12; $m++) {
    $r = $conn->query("SELECT COUNT(*) c FROM cases WHERE YEAR(created_at)=$year AND MONTH(created_at)=$m");
    $monthly_cases[$m] = $r->fetch_assoc()['c'];
}

$type_data = $conn->query("SELECT case_type, COUNT(*) cnt FROM cases WHERE $date_where GROUP BY case_type ORDER BY cnt DESC")->fetch_all(MYSQLI_ASSOC);
$status_data = $conn->query("SELECT status, COUNT(*) cnt FROM cases WHERE $date_where GROUP BY status ORDER BY cnt DESC")->fetch_all(MYSQLI_ASSOC);
$top_lawyers = $conn->query("SELECT u.full_name, COUNT(c.id) cnt FROM users u JOIN cases c ON u.id=c.filed_by WHERE u.role='lawyer' GROUP BY u.id ORDER BY cnt DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h1><p class="page-sub">System performance overview</p></div>
    <button onclick="window.print()" class="btn btn-outline-dark"><i class="fas fa-print me-2"></i>Print</button>
  </div>
  <div class="filter-bar mb-4">
    <form method="GET" class="d-flex gap-3 align-items-center">
      <div><label class="form-label mb-1">Year</label>
        <select name="year" class="form-select"><?php for ($y=date('Y');$y>=2020;$y--): ?><option value="<?= $y ?>" <?= $y==$year?'selected':'' ?>><?= $y ?></option><?php endfor; ?></select></div>
      <div><label class="form-label mb-1">Month</label>
        <select name="month" class="form-select"><option value="0">All Months</option>
          <?php $months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
          foreach ($months as $i=>$mn): ?>
          <option value="<?= $i+1 ?>" <?= ($i+1)==$month?'selected':'' ?>><?= $mn ?></option>
          <?php endforeach; ?></select></div>
      <div class="align-self-end"><button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Filter</button></div>
    </form>
  </div>

  <div class="row g-3 mb-4">
    <?php $report_stats = [
      ['label'=>'Total Cases Filed','value'=>$total_cases,'icon'=>'folder-open','color'=>'primary'],
      ['label'=>'Cases Resolved','value'=>$closed_cases,'icon'=>'check-circle','color'=>'success'],
      ['label'=>'Total Hearings','value'=>$total_hearings,'icon'=>'gavel','color'=>'info'],
      ['label'=>'Revenue Collected','value'=>format_money($total_revenue),'icon'=>'money-bill','color'=>'warning'],
    ]; foreach ($report_stats as $rs): ?>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-widget stat-<?= $rs['color'] ?>"><div class="sw-icon"><i class="fas fa-<?= $rs['icon'] ?>"></i></div><div class="sw-body"><div class="sw-number"><?= $rs['value'] ?></div><div class="sw-label"><?= $rs['label'] ?></div></div></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-4">
    <div class="col-md-4">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-chart-pie me-2"></i>Cases by Type</h5></div>
        <div class="p-3">
          <?php foreach ($type_data as $td): ?>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span><?= ucfirst($td['case_type']) ?></span>
            <div class="d-flex align-items-center gap-2">
              <div class="progress" style="width:100px;height:8px">
                <?php $pct = $total_cases ? round($td['cnt']/$total_cases*100) : 0; ?>
                <div class="progress-bar bg-primary" style="width:<?= $pct ?>%"></div>
              </div>
              <strong><?= $td['cnt'] ?></strong>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-chart-bar me-2"></i>Cases by Status</h5></div>
        <div class="p-3">
          <?php foreach ($status_data as $sd): ?>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <?= status_badge($sd['status']) ?>
            <strong><?= $sd['cnt'] ?></strong>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-user-tie me-2"></i>Top Lawyers (Cases Filed)</h5></div>
        <div class="p-3">
          <?php if (empty($top_lawyers)): ?><div class="text-muted text-center py-3">No data.</div>
          <?php else: foreach ($top_lawyers as $i=>$tl): ?>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
              <div class="user-avatar-sm"><?= strtoupper(substr($tl['full_name'],0,1)) ?></div>
              <span><?= h($tl['full_name']) ?></span>
            </div>
            <span class="badge bg-primary"><?= $tl['cnt'] ?> case<?= $tl['cnt']!=1?'s':'' ?></span>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
    <div class="col-12">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-chart-line me-2"></i>Monthly Case Filings — <?= $year ?></h5></div>
        <div class="p-3">
          <div class="monthly-chart">
            <?php $max = max(1, max($monthly_cases)); foreach ($monthly_cases as $m=>$cnt): ?>
            <div class="mc-bar-wrap">
              <div class="mc-bar" style="height:<?= round($cnt/$max*100) ?>%" title="<?= $cnt ?> cases"></div>
              <div class="mc-label"><?= ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'][$m-1] ?></div>
              <div class="mc-value"><?= $cnt ?></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
