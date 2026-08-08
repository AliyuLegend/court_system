<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_login();
$uid = $_SESSION['user_id'];
$page_title = 'Notifications';
$base_path = '';

// Mark all as read
if (isset($_GET['mark_all'])) {
    $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute();
    $ms = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
    $ms->bind_param("i",$uid); $ms->execute();
    header('Location: notifications.php'); exit;
}
// Mark single
if (isset($_GET['mark']) && is_numeric($_GET['mark'])) {
    $nid = intval($_GET['mark']);
    $ms = $conn->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?");
    $ms->bind_param("ii",$nid,$uid); $ms->execute();
    if (isset($_GET['link']) && $_GET['link']) { header('Location: ' . $_GET['link']); exit; }
}

$page = max(1,intval($_GET['page']??1)); $per_page=15; $offset=($page-1)*$per_page;
$cnt = $conn->prepare("SELECT COUNT(*) c FROM notifications WHERE user_id=?");
$cnt->bind_param("i",$uid); $cnt->execute();
$total = $cnt->get_result()->fetch_assoc()['c'];
$pages = ceil($total/$per_page);

$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bind_param("iii",$uid,$per_page,$offset); $stmt->execute();
$notifs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$unread = $conn->prepare("SELECT COUNT(*) c FROM notifications WHERE user_id=? AND is_read=0");
$unread->bind_param("i",$uid); $unread->execute();
$unread_count = $unread->get_result()->fetch_assoc()['c'];

include 'includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-bell me-2"></i>Notifications</h1>
    <p class="page-sub"><?= $unread_count ?> unread notification<?= $unread_count!=1?'s':'' ?></p></div>
    <?php if ($unread_count>0): ?>
    <a href="notifications.php?mark_all=1" class="btn btn-outline-primary"><i class="fas fa-check-double me-2"></i>Mark All Read</a>
    <?php endif; ?>
  </div>
  <div class="content-card">
    <?php if (empty($notifs)): ?>
    <div class="text-center py-5 text-muted"><i class="fas fa-bell-slash fa-3x d-block mb-3"></i>No notifications yet.</div>
    <?php else: foreach ($notifs as $n):
      $icon = ['info'=>'info-circle','success'=>'check-circle','warning'=>'exclamation-triangle','danger'=>'exclamation-circle'][$n['type']] ?? 'bell';
    ?>
    <div class="notif-row <?= $n['is_read']?'':'notif-row-unread' ?>">
      <div class="notif-icon-lg notif-<?= h($n['type']) ?>"><i class="fas fa-<?= $icon ?>"></i></div>
      <div class="notif-content flex-fill">
        <div class="notif-title-lg"><?= h($n['title']) ?><?= !$n['is_read']?'<span class="badge bg-danger ms-2">New</span>':'' ?></div>
        <div class="notif-msg"><?= h($n['message']) ?></div>
        <div class="notif-time-lg"><i class="fas fa-clock me-1"></i><?= format_datetime($n['created_at']) ?></div>
      </div>
      <div class="notif-actions">
        <?php if ($n['link']): ?>
        <a href="notifications.php?mark=<?= $n['id'] ?>&link=<?= urlencode($n['link']) ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye me-1"></i>View</a>
        <?php elseif (!$n['is_read']): ?>
        <a href="notifications.php?mark=<?= $n['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-check"></i></a>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>
  <?php if ($pages>1): ?>
  <div class="d-flex justify-content-center mt-3"><nav><ul class="pagination">
    <?php for ($p=1;$p<=$pages;$p++): ?><li class="page-item <?= $p==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a></li><?php endfor; ?>
  </ul></nav></div>
  <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
