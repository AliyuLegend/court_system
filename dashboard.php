<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_login();

$role = $_SESSION['user_role'];
$uid  = $_SESSION['user_id'];
$page_title = 'Dashboard';
$base_path = '';

// Stats by role
if ($role === 'admin') {
    $total_cases   = $conn->query("SELECT COUNT(*) c FROM cases")->fetch_assoc()['c'];
    $active_cases  = $conn->query("SELECT COUNT(*) c FROM cases WHERE status IN ('active','hearing','filed','pending')")->fetch_assoc()['c'];
    $total_users   = $conn->query("SELECT COUNT(*) c FROM users WHERE status='active'")->fetch_assoc()['c'];
    $today_hear    = $conn->query("SELECT COUNT(*) c FROM hearings WHERE hearing_date = CURDATE() AND status='scheduled'")->fetch_assoc()['c'];
    $pending_pay   = $conn->query("SELECT COUNT(*) c FROM payments WHERE status='pending'")->fetch_assoc()['c'];
    $closed_cases  = $conn->query("SELECT COUNT(*) c FROM cases WHERE status IN ('closed','judgement')")->fetch_assoc()['c'];
} elseif ($role === 'judge') {
    $total_cases   = $conn->prepare("SELECT COUNT(*) c FROM cases WHERE assigned_judge=?");
    $total_cases->bind_param("i",$uid); $total_cases->execute();
    $total_cases   = $total_cases->get_result()->fetch_assoc()['c'];
    $r = $conn->prepare("SELECT COUNT(*) c FROM hearings h JOIN cases c ON h.case_id=c.id WHERE c.assigned_judge=? AND h.hearing_date=CURDATE() AND h.status='scheduled'");
    $r->bind_param("i",$uid); $r->execute();
    $today_hear = $r->get_result()->fetch_assoc()['c'];
    $r2 = $conn->prepare("SELECT COUNT(*) c FROM cases WHERE assigned_judge=? AND status IN ('active','hearing')");
    $r2->bind_param("i",$uid); $r2->execute();
    $active_cases = $r2->get_result()->fetch_assoc()['c'];
    $total_users = $pending_pay = 0;
    $r3 = $conn->prepare("SELECT COUNT(*) c FROM cases WHERE assigned_judge=? AND status IN ('closed','judgement')");
    $r3->bind_param("i",$uid); $r3->execute();
    $closed_cases = $r3->get_result()->fetch_assoc()['c'];
} elseif ($role === 'registrar') {
    $total_cases  = $conn->query("SELECT COUNT(*) c FROM cases")->fetch_assoc()['c'];
    $active_cases = $conn->query("SELECT COUNT(*) c FROM cases WHERE status IN ('filed','pending','active','hearing')")->fetch_assoc()['c'];
    $today_hear   = $conn->query("SELECT COUNT(*) c FROM hearings WHERE hearing_date=CURDATE() AND status='scheduled'")->fetch_assoc()['c'];
    $pending_pay  = $conn->query("SELECT COUNT(*) c FROM payments WHERE status='pending'")->fetch_assoc()['c'];
    $total_users  = 0;
    $closed_cases = $conn->query("SELECT COUNT(*) c FROM cases WHERE status IN ('closed','judgement')")->fetch_assoc()['c'];
} else { // lawyer / public
    $r = $conn->prepare("SELECT COUNT(*) c FROM cases WHERE filed_by=?"); $r->bind_param("i",$uid); $r->execute();
    $total_cases = $r->get_result()->fetch_assoc()['c'];
    $r2 = $conn->prepare("SELECT COUNT(*) c FROM cases WHERE filed_by=? AND status IN ('active','hearing','filed','pending')"); $r2->bind_param("i",$uid); $r2->execute();
    $active_cases = $r2->get_result()->fetch_assoc()['c'];
    $r3 = $conn->prepare("SELECT COUNT(*) c FROM hearings h JOIN cases c ON h.case_id=c.id WHERE c.filed_by=? AND h.hearing_date=CURDATE()"); $r3->bind_param("i",$uid); $r3->execute();
    $today_hear = $r3->get_result()->fetch_assoc()['c'];
    $r4 = $conn->prepare("SELECT COUNT(*) c FROM cases WHERE filed_by=? AND status IN ('closed','judgement')"); $r4->bind_param("i",$uid); $r4->execute();
    $closed_cases = $r4->get_result()->fetch_assoc()['c'];
    $total_users = $pending_pay = 0;
}

// Recent cases
if (in_array($role, ['admin','registrar'])) {
    $recent_cases = $conn->query("SELECT c.*, u.full_name filer FROM cases c LEFT JOIN users u ON c.filed_by=u.id ORDER BY c.created_at DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
} elseif ($role === 'judge') {
    $stmt = $conn->prepare("SELECT c.*, u.full_name filer FROM cases c LEFT JOIN users u ON c.filed_by=u.id WHERE c.assigned_judge=? ORDER BY c.created_at DESC LIMIT 8");
    $stmt->bind_param("i",$uid); $stmt->execute();
    $recent_cases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $stmt = $conn->prepare("SELECT c.*, u.full_name filer FROM cases c LEFT JOIN users u ON c.filed_by=u.id WHERE c.filed_by=? ORDER BY c.created_at DESC LIMIT 8");
    $stmt->bind_param("i",$uid); $stmt->execute();
    $recent_cases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Upcoming hearings
$hear_query = in_array($role, ['admin','registrar'])
    ? "SELECT h.*, c.case_number, c.case_title, u.full_name judge_name FROM hearings h JOIN cases c ON h.case_id=c.id LEFT JOIN users u ON h.presiding_judge=u.id WHERE h.hearing_date >= CURDATE() AND h.status='scheduled' ORDER BY h.hearing_date, h.hearing_time LIMIT 5"
    : null;
if ($role === 'judge') {
    $hs = $conn->prepare("SELECT h.*, c.case_number, c.case_title FROM hearings h JOIN cases c ON h.case_id=c.id WHERE c.assigned_judge=? AND h.hearing_date >= CURDATE() AND h.status='scheduled' ORDER BY h.hearing_date LIMIT 5");
    $hs->bind_param("i",$uid); $hs->execute();
    $hearings = $hs->get_result()->fetch_all(MYSQLI_ASSOC);
} elseif ($hear_query) {
    $hearings = $conn->query($hear_query)->fetch_all(MYSQLI_ASSOC);
} else {
    $hs = $conn->prepare("SELECT h.*, c.case_number, c.case_title FROM hearings h JOIN cases c ON h.case_id=c.id WHERE c.filed_by=? AND h.hearing_date >= CURDATE() AND h.status='scheduled' ORDER BY h.hearing_date LIMIT 5");
    $hs->bind_param("i",$uid); $hs->execute();
    $hearings = $hs->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Recent notifications
$nstmt = $conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
$nstmt->bind_param("i",$uid); $nstmt->execute();
$notifications = $nstmt->get_result()->fetch_all(MYSQLI_ASSOC);

include 'includes/header.php';
?>

<div class="content-area">
  <div class="page-header">
    <div>
      <h1 class="page-title"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h1>
      <p class="page-sub">Welcome back, <?= h(explode(' ', $_SESSION['user_name'])[0]) ?>! <?= ucfirst($role) ?> Portal &mdash; <?= date('l, d F Y') ?></p>
    </div>
    <?php if (in_array($role, ['lawyer','public','admin','registrar'])): ?>
    <a href="cases/file.php" class="btn btn-gold"><i class="fas fa-plus me-2"></i>File New Case</a>
    <?php endif; ?>
  </div>

  <!-- Stats Cards -->
  <div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
      <div class="stat-widget stat-primary">
        <div class="sw-icon"><i class="fas fa-folder-open"></i></div>
        <div class="sw-body">
          <div class="sw-number"><?= number_format($total_cases) ?></div>
          <div class="sw-label"><?= $role === 'admin' ? 'Total Cases' : 'My Cases' ?></div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-widget stat-warning">
        <div class="sw-icon"><i class="fas fa-spinner"></i></div>
        <div class="sw-body">
          <div class="sw-number"><?= number_format($active_cases) ?></div>
          <div class="sw-label">Active Cases</div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-widget stat-info">
        <div class="sw-icon"><i class="fas fa-gavel"></i></div>
        <div class="sw-body">
          <div class="sw-number"><?= number_format($today_hear) ?></div>
          <div class="sw-label">Today's Hearings</div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-widget stat-success">
        <div class="sw-icon"><i class="fas fa-check-circle"></i></div>
        <div class="sw-body">
          <div class="sw-number"><?= number_format($closed_cases) ?></div>
          <div class="sw-label">Resolved Cases</div>
        </div>
      </div>
    </div>
    <?php if ($role === 'admin'): ?>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-widget stat-dark">
        <div class="sw-icon"><i class="fas fa-users"></i></div>
        <div class="sw-body">
          <div class="sw-number"><?= number_format($total_users) ?></div>
          <div class="sw-label">Active Users</div>
        </div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="stat-widget stat-danger">
        <div class="sw-icon"><i class="fas fa-exclamation-circle"></i></div>
        <div class="sw-body">
          <div class="sw-number"><?= number_format($pending_pay) ?></div>
          <div class="sw-label">Pending Payments</div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <div class="row g-4">
    <!-- Recent Cases -->
    <div class="col-lg-8">
      <div class="content-card">
        <div class="card-header-custom">
          <h5 class="card-title-custom"><i class="fas fa-folder me-2"></i>Recent Cases</h5>
          <a href="cases/index.php" class="btn btn-sm btn-outline-primary">View All</a>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle">
            <thead><tr>
              <th>Case No.</th><th>Title</th><th>Type</th><th>Status</th><th>Date Filed</th><th></th>
            </tr></thead>
            <tbody>
              <?php if (empty($recent_cases)): ?>
              <tr><td colspan="6" class="text-center py-4 text-muted"><i class="fas fa-folder-open fa-2x d-block mb-2"></i>No cases found</td></tr>
              <?php else: foreach ($recent_cases as $case): ?>
              <tr>
                <td><a href="cases/view.php?id=<?= $case['id'] ?>" class="case-link fw-600"><?= h($case['case_number']) ?></a></td>
                <td><span class="text-truncate d-block" style="max-width:180px" title="<?= h($case['case_title']) ?>"><?= h($case['case_title']) ?></span></td>
                <td><span class="badge bg-light text-dark"><?= ucfirst($case['case_type']) ?></span></td>
                <td><?= status_badge($case['status']) ?></td>
                <td><?= format_date($case['created_at']) ?></td>
                <td><a href="cases/view.php?id=<?= $case['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Sidebar column -->
    <div class="col-lg-4">
      <!-- Upcoming Hearings -->
      <div class="content-card mb-4">
        <div class="card-header-custom">
          <h5 class="card-title-custom"><i class="fas fa-calendar-alt me-2"></i>Upcoming Hearings</h5>
          <?php if (can_manage_hearings($role)): ?>
          <a href="hearings/index.php" class="btn btn-sm btn-outline-info">All</a>
          <?php endif; ?>
        </div>
        <?php if (empty($hearings)): ?>
        <div class="text-center py-3 text-muted"><i class="fas fa-calendar-times fa-2x d-block mb-2"></i>No upcoming hearings</div>
        <?php else: foreach ($hearings as $h): ?>
        <div class="hearing-item">
          <div class="hearing-date">
            <div class="hd-day"><?= date('d', strtotime($h['hearing_date'])) ?></div>
            <div class="hd-month"><?= date('M', strtotime($h['hearing_date'])) ?></div>
          </div>
          <div class="hearing-info">
            <div class="hi-case"><?= h($h['case_number']) ?></div>
            <div class="hi-title"><?= h(mb_substr($h['case_title'], 0, 35)) ?>...</div>
            <div class="hi-time"><i class="fas fa-clock me-1"></i><?= format_time($h['hearing_time']) ?></div>
          </div>
        </div>
        <?php endforeach; endif; ?>
      </div>

      <!-- Recent Notifications -->
      <div class="content-card">
        <div class="card-header-custom">
          <h5 class="card-title-custom"><i class="fas fa-bell me-2"></i>Notifications</h5>
          <a href="notifications.php" class="btn btn-sm btn-outline-warning">All</a>
        </div>
        <?php if (empty($notifications)): ?>
        <div class="text-center py-3 text-muted"><i class="fas fa-bell-slash fa-2x d-block mb-2"></i>No notifications</div>
        <?php else: foreach ($notifications as $n): ?>
        <div class="notif-item <?= $n['is_read'] ? '' : 'notif-unread' ?>">
          <div class="notif-icon notif-<?= h($n['type']) ?>"><i class="fas fa-<?= $n['type']==='success'?'check':($n['type']==='warning'?'exclamation':'info') ?>"></i></div>
          <div class="notif-body">
            <div class="notif-title"><?= h($n['title']) ?></div>
            <div class="notif-time"><?= format_datetime($n['created_at']) ?></div>
          </div>
        </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
