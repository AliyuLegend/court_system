<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin'], '../dashboard.php');
$page_title = 'User Management';
$base_path  = '../';

$search = trim($_GET['search']??'');
$role_f = $_GET['role']??'';
$per_page = 10; $page = max(1,intval($_GET['page']??1)); $offset = ($page-1)*$per_page;

$where = []; $params = []; $types = '';
if ($search) { $where[] = "(full_name LIKE ? OR email LIKE ?)"; $s = "%$search%"; $params = [$s,$s]; $types = 'ss'; }
if ($role_f)  { $where[] = "role=?"; $params[] = $role_f; $types .= 's'; }
$ws = $where ? 'WHERE '.implode(' AND ',$where) : '';

$cnt = $conn->prepare("SELECT COUNT(*) cnt FROM users $ws");
if ($params) $cnt->bind_param($types,...$params); $cnt->execute();
$total = $cnt->get_result()->fetch_assoc()['cnt'];
$pages = ceil($total/$per_page);

$sql = "SELECT * FROM users $ws ORDER BY created_at DESC LIMIT ? OFFSET ?";
$fp = array_merge($params,[$per_page,$offset]); $ft = $types.'ii';
$stmt = $conn->prepare($sql); $stmt->bind_param($ft,...$fp); $stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-users me-2"></i>User Management</h1><p class="page-sub">Manage all system users</p></div>
    <a href="add_user.php" class="btn btn-gold"><i class="fas fa-user-plus me-2"></i>Add User</a>
  </div>
  <?= flash_message() ?>
  <div class="filter-bar mb-4">
    <form method="GET" class="row g-2">
      <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search name or email..." value="<?= h($search) ?>"></div>
      <div class="col-md-3"><select name="role" class="form-select">
        <option value="">All Roles</option>
        <?php foreach (['admin','judge','registrar','lawyer','public'] as $r): ?>
        <option value="<?= $r ?>" <?= $role_f===$r?'selected':'' ?>><?= ucfirst($r) ?></option>
        <?php endforeach; ?></select></div>
      <div class="col-auto"><button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i>Search</button>
      <a href="users.php" class="btn btn-outline-secondary ms-1"><i class="fas fa-times"></i></a></div>
    </form>
  </div>
  <div class="content-card">
    <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-list me-2"></i><?= number_format($total) ?> User<?= $total!=1?'s':'' ?></h5></div>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
        <tbody>
          <?php if (empty($users)): ?>
          <tr><td colspan="8" class="text-center py-4 text-muted">No users found.</td></tr>
          <?php else: $i=$offset+1; foreach ($users as $u): ?>
          <tr>
            <td><?= $i++ ?></td>
            <td><div class="d-flex align-items-center gap-2">
              <div class="user-avatar-sm"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
              <div><div class="fw-500"><?= h($u['full_name']) ?></div><?php if ($u['bar_number']): ?><small class="text-muted"><?= h($u['bar_number']) ?></small><?php endif; ?></div>
            </div></td>
            <td><?= h($u['email']) ?></td>
            <td><?= h($u['phone']??'—') ?></td>
            <td><?= role_badge($u['role']) ?></td>
            <td><?= status_badge($u['status']) ?></td>
            <td><small><?= $u['last_login'] ? format_datetime($u['last_login']) : 'Never' ?></small></td>
            <td><div class="d-flex gap-1">
              <a href="edit_user.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
              <?php if ($u['status']==='active' && $u['id']!=$_SESSION['user_id']): ?>
              <a href="toggle_user.php?id=<?= $u['id'] ?>&action=suspend&csrf=<?= generate_csrf_token() ?>" class="btn btn-sm btn-outline-warning" onclick="return confirm('Suspend this user?')" title="Suspend"><i class="fas fa-ban"></i></a>
              <?php elseif ($u['status']!='active'): ?>
              <a href="toggle_user.php?id=<?= $u['id'] ?>&action=activate&csrf=<?= generate_csrf_token() ?>" class="btn btn-sm btn-outline-success" title="Activate"><i class="fas fa-check"></i></a>
              <?php endif; ?>
            </div></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages>1): ?>
    <div class="d-flex justify-content-center mt-3"><nav><ul class="pagination">
      <?php for ($p=1;$p<=$pages;$p++): ?><li class="page-item <?= $p==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role_f) ?>"><?= $p ?></a></li><?php endfor; ?>
    </ul></nav></div>
    <?php endif; ?>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
