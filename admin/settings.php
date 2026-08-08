<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin'], '../dashboard.php');
$page_title = 'System Settings';
$base_path  = '../';

$errors = [];
$settings = ['court_name','court_address','court_phone','court_email',
             'filing_fee_civil','filing_fee_criminal','filing_fee_family',
             'filing_fee_commercial','filing_fee_land','filing_fee_other'];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf_token($_POST['csrf_token']??'')) {
        $errors[] = 'Invalid request. Please reload the page and try again.';
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            foreach ($settings as $key) {
                $val = trim($_POST[$key]??'');
                $stmt->bind_param("ss", $key, $val);
                $stmt->execute();
            }
            $_SESSION['success']='Settings saved successfully.';
            header('Location: settings.php'); exit;
        } catch (mysqli_sql_exception $e) {
            error_log('Settings save failed: ' . $e->getMessage());
            $errors[] = 'Failed to save settings. Please try again or contact support.';
        } catch (Exception $e) {
            error_log('Settings save failed: ' . $e->getMessage());
            $errors[] = 'An unexpected error occurred. Please try again.';
        }
    }
}

$sets = [];
$res = $conn->query("SELECT setting_key, setting_value FROM settings");
while ($r = $res->fetch_assoc()) $sets[$r['setting_key']] = $r['setting_value'];

if (!empty($errors)) {
    foreach ($settings as $key) {
        $sets[$key] = trim($_POST[$key] ?? $sets[$key] ?? '');
    }
}

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header d-flex align-items-center justify-content-between">
    <div>
      <h1 class="page-title"><i class="fas fa-cog me-2"></i>System Settings</h1>
      <p class="page-sub">Configure court system parameters</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
  </div>
  <?= flash_message() ?>
  <?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><strong>Unable to save settings.</strong><ul class="mb-0 ps-3 mt-2"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
    <div class="row g-4">
      <div class="col-lg-6">
        <div class="content-card mb-4">
          <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-building me-2"></i>Court Information</h5></div>
          <div class="row g-3 p-3">
            <div class="col-12"><label class="form-label">Court Name</label><input type="text" name="court_name" class="form-control" value="<?= h($sets['court_name']??'') ?>"></div>
            <div class="col-12"><label class="form-label">Address</label><textarea name="court_address" class="form-control" rows="2"><?= h($sets['court_address']??'') ?></textarea></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="court_phone" class="form-control" value="<?= h($sets['court_phone']??'') ?>"></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="court_email" class="form-control" value="<?= h($sets['court_email']??'') ?>"></div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="content-card mb-4">
          <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-money-bill me-2"></i>Filing Fees (₦)</h5></div>
          <div class="row g-3 p-3">
            <?php foreach (['civil'=>'Civil','criminal'=>'Criminal','family'=>'Family','commercial'=>'Commercial','land'=>'Land/Property','other'=>'Other'] as $k=>$l): ?>
            <div class="col-md-6"><label class="form-label"><?= $l ?></label><input type="number" name="filing_fee_<?= $k ?>" class="form-control" step="0.01" value="<?= h($sets["filing_fee_$k"]??'') ?>"></div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <div class="d-flex gap-2">
      <a href="index.php" class="btn btn-outline-secondary btn-lg"><i class="fas fa-arrow-left me-1"></i>Back</a>
      <button type="submit" class="btn btn-gold btn-lg"><i class="fas fa-save me-2"></i>Save All Settings</button>
    </div>
  </form>
</div>
<?php include '../includes/footer.php'; ?>
