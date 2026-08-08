<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_login('../login.php');
$role = $_SESSION['user_role'];
$uid  = $_SESSION['user_id'];
$page_title = 'Hearings';
$base_path  = '../';

$date   = $_GET['date'] ?? '';
$status = $_GET['status'] ?? '';
$per_page = 12; $page = max(1, intval($_GET['page']??1)); $offset = ($page-1)*$per_page;

$where = []; $params = []; $types = '';
if (in_array($role,['lawyer','public'])) {
    $where[] = "c.filed_by=?"; $params[] = $uid; $types .= 'i';
} elseif ($role === 'judge') {
    $where[] = "c.assigned_judge=?"; $params[] = $uid; $types .= 'i';
}
if ($date)   { $where[] = "h.hearing_date=?"; $params[] = $date; $types .= 's'; }
if ($status) { $where[] = "h.status=?"; $params[] = $status; $types .= 's'; }
$ws = $where ? 'WHERE '.implode(' AND ',$where) : '';

$cnt = $conn->prepare("SELECT COUNT(*) cnt FROM hearings h JOIN cases c ON h.case_id=c.id $ws");
if ($params) $cnt->bind_param($types,...$params);
$cnt->execute(); $total = $cnt->get_result()->fetch_assoc()['cnt'];
$pages = ceil($total/$per_page);

$sql = "SELECT h.*, c.case_number, c.case_title, c.id case_db_id, u.full_name judge_name FROM hearings h JOIN cases c ON h.case_id=c.id LEFT JOIN users u ON h.presiding_judge=u.id $ws ORDER BY h.hearing_date DESC, h.hearing_time DESC LIMIT ? OFFSET ?";
$fp = array_merge($params,[$per_page,$offset]); $ft = $types.'ii';
$stmt = $conn->prepare($sql); $stmt->bind_param($ft,...$fp); $stmt->execute();
$hearings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-gavel me-2"></i>Court Hearings</h1><p class="page-sub">View and manage all scheduled hearings</p></div>
    <?php if (can_manage_hearings($role)): ?>
    <a href="schedule.php" class="btn btn-gold"><i class="fas fa-plus me-2"></i>Schedule Hearing</a>
    <?php endif; ?>
  </div>
  <?= flash_message() ?>
  <div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-3"><input type="date" name="date" class="form-control" value="<?= h($date) ?>"></div>
      <div class="col-md-3"><select name="status" class="form-select">
        <option value="">All Statuses</option>
        <?php foreach (['scheduled','completed','adjourned','cancelled'] as $s): ?>
        <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select></div>
      <div class="col-auto"><button type="submit" class="btn btn-primary"><i class="fas fa-filter me-1"></i>Filter</button>
      <a href="index.php" class="btn btn-outline-secondary ms-1"><i class="fas fa-times"></i></a></div>
    </form>
  </div>
  <div class="content-card">
    <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-calendar me-2"></i><?= number_format($total) ?> Hearing<?= $total!=1?'s':'' ?></h5></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead><tr><th>Case No.</th><th>Case Title</th><th>Date</th><th>Time</th><th>Type</th><th>Courtroom</th><th>Judge</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (empty($hearings)): ?>
          <tr><td colspan="9" class="text-center py-5 text-muted"><i class="fas fa-calendar-times fa-3x d-block mb-3"></i>No hearings found.</td></tr>
          <?php else: foreach ($hearings as $h): ?>
          <tr class="<?= $h['hearing_date']===date('Y-m-d')?'table-warning':'' ?>">
            <td><a href="../cases/view.php?id=<?= $h['case_db_id'] ?>" class="case-link"><?= h($h['case_number']) ?></a></td>
            <td><span style="max-width:180px;display:block" class="text-truncate" title="<?= h($h['case_title']) ?>"><?= h($h['case_title']) ?></span></td>
            <td><strong><?= format_date($h['hearing_date']) ?></strong><?php if ($h['hearing_date']===date('Y-m-d')): ?><span class="badge bg-warning text-dark ms-1">Today</span><?php endif; ?></td>
            <td><?= format_time($h['hearing_time']) ?></td>
            <td><span class="badge bg-light text-dark border"><?= h($h['hearing_type']) ?></span></td>
            <td><?= h($h['courtroom']) ?></td>
            <td><?= h($h['judge_name']??'TBD') ?></td>
            <td><?= status_badge($h['status']) ?></td>
            <td><div class="d-flex gap-1">
              <a href="view.php?id=<?= $h['id'] ?>" class="btn btn-sm btn-outline-info" title="View"><i class="fas fa-eye"></i></a>
              <?php if (can_manage_hearings($role)): ?>
              <a href="edit.php?id=<?= $h['id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fas fa-edit"></i></a>
              <?php endif; ?>
            </div></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages>1): ?>
    <div class="d-flex justify-content-center mt-3"><nav><ul class="pagination">
      <?php for ($p=1;$p<=$pages;$p++): ?>
      <li class="page-item <?= $p==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $p ?>&date=<?= urlencode($date) ?>&status=<?= urlencode($status) ?>"><?= $p ?></a></li>
      <?php endfor; ?>
    </ul></nav></div>
    <?php endif; ?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
