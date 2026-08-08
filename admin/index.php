<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin'], '../dashboard.php');
$page_title = 'Admin Panel';
$base_path  = '../';

$stats = [
    'Total Cases'     => $conn->query("SELECT COUNT(*) c FROM cases")->fetch_assoc()['c'],
    'Active Cases'    => $conn->query("SELECT COUNT(*) c FROM cases WHERE status IN ('active','hearing','filed','pending')")->fetch_assoc()['c'],
    'Total Users'     => $conn->query("SELECT COUNT(*) c FROM users")->fetch_assoc()['c'],
    'Total Payments'  => format_money($conn->query("SELECT COALESCE(SUM(amount),0) c FROM payments WHERE status='confirmed'")->fetch_assoc()['c']),
    'Hearings Today'  => $conn->query("SELECT COUNT(*) c FROM hearings WHERE hearing_date=CURDATE()")->fetch_assoc()['c'],
    'Pending Payments'=> $conn->query("SELECT COUNT(*) c FROM payments WHERE status='pending'")->fetch_assoc()['c'],
];

// Cases by type
$by_type = $conn->query("SELECT case_type, COUNT(*) cnt FROM cases GROUP BY case_type")->fetch_all(MYSQLI_ASSOC);
// Cases by status
$by_status = $conn->query("SELECT status, COUNT(*) cnt FROM cases GROUP BY status")->fetch_all(MYSQLI_ASSOC);
// Recent users
$recent_users = $conn->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
// Recent cases
$recent_cases = $conn->query("SELECT c.*, u.full_name filer FROM cases c LEFT JOIN users u ON c.filed_by=u.id ORDER BY c.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-cogs me-2"></i>Admin Panel</h1><p class="page-sub">System overview and management</p></div>
  </div>
  <?= flash_message() ?>
  <div class="row g-3 mb-4">
    <?php $icons = ['folder-open','spinner','users','money-bill','gavel','exclamation-circle'];
    $colors = ['primary','warning','info','success','dark','danger'];
    $i = 0;
    foreach ($stats as $label => $val): ?>
    <div class="col-sm-6 col-xl-4">
      <div class="stat-widget stat-<?= $colors[$i] ?>">
        <div class="sw-icon"><i class="fas fa-<?= $icons[$i] ?>"></i></div>
        <div class="sw-body"><div class="sw-number"><?= $val ?></div><div class="sw-label"><?= $label ?></div></div>
      </div>
    </div>
    <?php $i++; endforeach; ?>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-md-6">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-chart-pie me-2"></i>Cases by Type</h5></div>
        <div class="p-3">
          <?php foreach ($by_type as $bt): ?>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span><?= ucfirst($bt['case_type']) ?></span>
            <div class="d-flex align-items-center gap-2">
              <div class="progress flex-fill" style="width:120px;height:8px">
                <?php $pct = $stats['Total Cases'] ? round($bt['cnt']/$stats['Total Cases']*100) : 0; ?>
                <div class="progress-bar bg-primary" style="width:<?= $pct ?>%"></div>
              </div>
              <span class="badge bg-primary"><?= $bt['cnt'] ?></span>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-chart-bar me-2"></i>Cases by Status</h5></div>
        <div class="p-3">
          <?php foreach ($by_status as $bs): ?>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span><?= ucfirst($bs['status']) ?></span>
            <span><?= status_badge($bs['status']) ?> <span class="badge bg-secondary ms-1"><?= $bs['cnt'] ?></span></span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-4">
    <!-- Quick Actions -->
    <div class="col-md-4">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-bolt me-2"></i>Quick Actions</h5></div>
        <div class="p-3 d-grid gap-2">
          <a href="users.php" class="btn btn-outline-primary"><i class="fas fa-users me-2"></i>Manage Users</a>
          <a href="add_user.php" class="btn btn-outline-success"><i class="fas fa-user-plus me-2"></i>Add User</a>
          <a href="../cases/file.php" class="btn btn-outline-info"><i class="fas fa-file-alt me-2"></i>File New Case</a>
          <a href="../hearings/schedule.php" class="btn btn-outline-warning"><i class="fas fa-calendar-plus me-2"></i>Schedule Hearing</a>
          <a href="../payments/index.php" class="btn btn-outline-dark"><i class="fas fa-money-bill me-2"></i>View Payments</a>
          <a href="reports.php" class="btn btn-outline-danger"><i class="fas fa-chart-bar me-2"></i>View Reports</a>
          <a href="settings.php" class="btn btn-outline-secondary"><i class="fas fa-cog me-2"></i>System Settings</a>
        </div>
      </div>
    </div>
    <!-- Recent Users -->
    <div class="col-md-4">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-user-clock me-2"></i>Recent Users</h5><a href="users.php" class="btn btn-sm btn-outline-primary">All</a></div>
        <?php foreach ($recent_users as $u): ?>
        <div class="user-list-item">
          <div class="uli-avatar"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
          <div class="uli-info">
            <div class="uli-name"><?= h($u['full_name']) ?></div>
            <div class="uli-role"><?= role_badge($u['role']) ?> <?= status_badge($u['status']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <!-- Recent Cases -->
    <div class="col-md-4">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-folder me-2"></i>Recent Cases</h5><a href="../cases/index.php" class="btn btn-sm btn-outline-primary">All</a></div>
        <?php foreach ($recent_cases as $c): ?>
        <div class="recent-case-item">
          <a href="../cases/view.php?id=<?= $c['id'] ?>" class="rci-number"><?= h($c['case_number']) ?></a>
          <div class="rci-title"><?= h(mb_substr($c['case_title'],0,35)) ?>...</div>
          <div><?= status_badge($c['status']) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
