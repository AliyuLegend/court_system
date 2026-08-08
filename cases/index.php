<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_login('../login.php');

$role = $_SESSION['user_role'];
$uid  = $_SESSION['user_id'];
$page_title = 'Cases';
$base_path = '../';

// Filters
$search   = trim($_GET['search'] ?? '');
$status   = $_GET['status'] ?? '';
$type     = $_GET['type'] ?? '';
$per_page = 10;
$page     = max(1, intval($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

// Build query
$where = [];
$params = [];
$types  = '';

if ($role === 'lawyer' || $role === 'public') {
    $where[] = "c.filed_by = ?"; $params[] = $uid; $types .= 'i';
}
if ($search) {
    $where[] = "(c.case_number LIKE ? OR c.case_title LIKE ? OR c.plaintiff_name LIKE ? OR c.defendant_name LIKE ?)";
    $s = "%$search%"; $params = array_merge($params, [$s,$s,$s,$s]); $types .= 'ssss';
}
if ($status) { $where[] = "c.status = ?"; $params[] = $status; $types .= 's'; }
if ($type)   { $where[] = "c.case_type = ?"; $params[] = $type; $types .= 's'; }

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count
$count_sql = "SELECT COUNT(*) cnt FROM cases c $where_sql";
$stmt = $conn->prepare($count_sql);
if ($params) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['cnt'];
$pages = ceil($total / $per_page);

// Fetch
$sql = "SELECT c.*, u.full_name filer, j.full_name judge_name FROM cases c LEFT JOIN users u ON c.filed_by=u.id LEFT JOIN users j ON c.assigned_judge=j.id $where_sql ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
$fetch_params = array_merge($params, [$per_page, $offset]);
$fetch_types  = $types . 'ii';
$stmt = $conn->prepare($sql);
$stmt->bind_param($fetch_types, ...$fetch_params);
$stmt->execute();
$cases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div>
      <h1 class="page-title"><i class="fas fa-folder-open me-2"></i>Court Cases</h1>
      <p class="page-sub">Manage and track all filed cases</p>
    </div>
    <?php if (in_array($role, ['admin','registrar','lawyer','public'])): ?>
    <a href="file.php" class="btn btn-gold"><i class="fas fa-plus me-2"></i>File New Case</a>
    <?php endif; ?>
  </div>

  <?= flash_message() ?>

  <!-- Filters -->
  <div class="filter-bar mb-4">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Search by case no., title, party name..." value="<?= h($search) ?>">
      </div>
      <div class="col-md-2">
        <select name="status" class="form-select">
          <option value="">All Statuses</option>
          <?php foreach (['filed','pending','active','hearing','judgement','closed','dismissed','appealed'] as $s): ?>
          <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="type" class="form-select">
          <option value="">All Types</option>
          <?php foreach (['civil','criminal','family','commercial','land','other'] as $t): ?>
          <option value="<?= $t ?>" <?= $type===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Search</button>
        <a href="index.php" class="btn btn-outline-secondary ms-1"><i class="fas fa-times"></i></a>
      </div>
    </form>
  </div>

  <div class="content-card">
    <div class="card-header-custom">
      <h5 class="card-title-custom">
        <i class="fas fa-list me-2"></i>
        <?= number_format($total) ?> Case<?= $total != 1 ? 's' : '' ?> Found
      </h5>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Case Number</th>
            <th>Title</th>
            <th>Type</th>
            <th>Plaintiff</th>
            <th>Defendant</th>
            <th>Status</th>
            <th>Priority</th>
            <th>Date Filed</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($cases)): ?>
          <tr><td colspan="10" class="text-center py-5 text-muted">
            <i class="fas fa-folder-open fa-3x d-block mb-3"></i>
            No cases found matching your criteria.
            <?php if (in_array($role, ['admin','registrar','lawyer','public'])): ?>
            <br><a href="file.php" class="btn btn-gold mt-3"><i class="fas fa-plus me-2"></i>File First Case</a>
            <?php endif; ?>
          </td></tr>
          <?php else: $i = $offset + 1; foreach ($cases as $c): ?>
          <tr>
            <td class="text-muted small"><?= $i++ ?></td>
            <td><a href="view.php?id=<?= $c['id'] ?>" class="case-link fw-600"><?= h($c['case_number']) ?></a></td>
            <td>
              <div class="fw-500" style="max-width:200px"><?= h(mb_substr($c['case_title'],0,40)) ?><?= strlen($c['case_title'])>40?'...':'' ?></div>
              <?php if ($c['judge_name']): ?>
              <small class="text-muted"><i class="fas fa-user-tie me-1"></i><?= h($c['judge_name']) ?></small>
              <?php endif; ?>
            </td>
            <td><span class="badge bg-light text-dark border"><?= ucfirst($c['case_type']) ?></span></td>
            <td><?= h($c['plaintiff_name']) ?></td>
            <td><?= h($c['defendant_name']) ?></td>
            <td><?= status_badge($c['status']) ?></td>
            <td><?= priority_badge($c['priority']) ?></td>
            <td><small><?= format_date($c['created_at']) ?></small></td>
            <td>
              <div class="d-flex gap-1">
                <a href="view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="fas fa-eye"></i></a>
                <?php if (can_edit_case($role)): ?>
                <a href="edit.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fas fa-edit"></i></a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="d-flex justify-content-center mt-3">
      <nav><ul class="pagination">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
        <li class="page-item <?= $p==$page?'active':'' ?>">
          <a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&type=<?= urlencode($type) ?>"><?= $p ?></a>
        </li>
        <?php endfor; ?>
      </ul></nav>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
