<?php
/**
 * INSTALLER — Magistrate Court Lafia Filing System
 * Run this file ONCE via browser: http://localhost/court_system/install.php
 * DELETE this file after installation!
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'court_system');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
if ($conn->connect_error) {
    die("<h2>Connection failed: " . $conn->connect_error . "</h2><p>Edit DB credentials in install.php and config/database.php</p>");
}

$log = [];
$ok  = true;

// Create DB
if ($conn->query("CREATE DATABASE IF NOT EXISTS `court_system` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    $log[] = ['ok','Database `court_system` created/verified.'];
} else { $log[] = ['err','Failed to create database: '.$conn->error]; $ok=false; }

$conn->select_db('court_system');

$tables = [
"CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin','judge','registrar','lawyer','public') NOT NULL DEFAULT 'public',
    bar_number VARCHAR(50),
    address TEXT,
    gender ENUM('male','female','other'),
    status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)",
"CREATE TABLE IF NOT EXISTS cases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_number VARCHAR(50) NOT NULL UNIQUE,
    case_title VARCHAR(255) NOT NULL,
    case_type ENUM('civil','criminal','family','commercial','land','other') NOT NULL,
    plaintiff_name VARCHAR(100) NOT NULL,
    plaintiff_address TEXT, plaintiff_phone VARCHAR(20), plaintiff_email VARCHAR(100),
    defendant_name VARCHAR(100) NOT NULL,
    defendant_address TEXT, defendant_phone VARCHAR(20), defendant_email VARCHAR(100),
    description TEXT, relief_sought TEXT,
    status ENUM('filed','pending','active','hearing','judgement','closed','dismissed','appealed') NOT NULL DEFAULT 'filed',
    priority ENUM('normal','urgent','high') NOT NULL DEFAULT 'normal',
    filed_by INT, assigned_judge INT, assigned_registrar INT,
    filing_fee DECIMAL(10,2) DEFAULT 0.00, fee_paid TINYINT(1) DEFAULT 0,
    court_verdict TEXT, verdict_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (filed_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_judge) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_registrar) REFERENCES users(id) ON DELETE SET NULL
)",
"CREATE TABLE IF NOT EXISTS case_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL, document_name VARCHAR(255) NOT NULL,
    document_type VARCHAR(100), original_name VARCHAR(255),
    file_path VARCHAR(255) NOT NULL, file_size INT, description TEXT, uploaded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
)",
"CREATE TABLE IF NOT EXISTS hearings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL, hearing_date DATE NOT NULL, hearing_time TIME NOT NULL,
    courtroom VARCHAR(100) DEFAULT 'Court Room 1',
    presiding_judge INT,
    hearing_type ENUM('Mention','Hearing','Motion','Judgment','Arraignment','Bail','Other') DEFAULT 'Mention',
    agenda TEXT, notes TEXT, outcome TEXT, next_hearing_date DATE,
    status ENUM('scheduled','adjourned','completed','cancelled') NOT NULL DEFAULT 'scheduled',
    created_by INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (presiding_judge) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
)",
"CREATE TABLE IF NOT EXISTS case_updates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL, update_type VARCHAR(100) DEFAULT 'General',
    update_text TEXT NOT NULL, updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
)",
"CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    case_id INT NOT NULL, payer_name VARCHAR(100),
    amount DECIMAL(10,2) NOT NULL, payment_date DATE NOT NULL,
    payment_method ENUM('cash','bank_transfer','online','cheque') DEFAULT 'cash',
    receipt_number VARCHAR(50) UNIQUE, bank_name VARCHAR(100), transaction_ref VARCHAR(100),
    description TEXT,
    status ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
    processed_by INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (case_id) REFERENCES cases(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
)",
"CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL, title VARCHAR(255) NOT NULL, message TEXT NOT NULL,
    type ENUM('info','success','warning','danger') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0, link VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)",
"CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE, setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)",
];

foreach ($tables as $sql) {
    $tname = preg_match('/TABLE IF NOT EXISTS (\w+)/', $sql, $m) ? $m[1] : 'unknown';
    if ($conn->query($sql)) $log[] = ['ok', "Table `$tname` created/verified."];
    else { $log[] = ['err', "Table `$tname` failed: ".$conn->error]; $ok=false; }
}

// Default settings
$default_settings = [
    ['court_name','Magistrate Court Lafia'],
    ['court_address','Court House, Commercial Avenue, Lafia, Nasarawa State, Nigeria'],
    ['court_phone','+234-800-000-0000'],
    ['court_email','info@magistratelafia.gov.ng'],
    ['filing_fee_civil','5000'],['filing_fee_criminal','3000'],
    ['filing_fee_family','2000'],['filing_fee_commercial','10000'],
    ['filing_fee_land','7500'],['filing_fee_other','2500'],
    ['maintenance_mode','0'],['case_number_prefix','MCL'],
];
foreach ($default_settings as [$k,$v]) {
    $conn->query("INSERT IGNORE INTO settings (setting_key,setting_value) VALUES ('$k','$v')");
}
$log[] = ['ok','Default settings inserted.'];

// Default users
$default_users = [
    ['Court Administrator','admin@magistratelafia.gov.ng','Admin@123','08012345678','admin'],
    ['Hon. Justice Abubakar Musa','judge@magistratelafia.gov.ng','Admin@123','08023456789','judge'],
    ['Mr. Ibrahim Sule','registrar@magistratelafia.gov.ng','Admin@123','08034567890','registrar'],
    ['Barr. Amina Yusuf','lawyer@magistratelafia.gov.ng','Admin@123','08045678901','lawyer'],
];
foreach ($default_users as [$name,$email,$pw,$phone,$role]) {
    $chk = $conn->prepare("SELECT id FROM users WHERE email=?");
    $chk->bind_param("s",$email); $chk->execute();
    if ($chk->get_result()->num_rows === 0) {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $ins = $conn->prepare("INSERT INTO users (full_name,email,password,phone,role,status) VALUES (?,?,?,?,?,'active')");
        $ins->bind_param("sssss",$name,$email,$hash,$phone,$role);
        $ins->execute() ? ($log[] = ['ok',"User '$name' ($role) created."]) : ($log[] = ['warn',"User '$name' may already exist."]);
    } else { $log[] = ['warn',"User '$email' already exists — skipped."]; }
}

// Upload directory
$upload_dir = __DIR__ . '/uploads/documents/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
file_put_contents($upload_dir . '.htaccess', "Options -Indexes\n<FilesMatch '\.(php|php5|phtml)$'>\nDeny from all\n</FilesMatch>\n");
$log[] = ['ok','Upload directory ready.'];
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Installation — MCL Court Filing System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-light"><div class="container py-5"><div class="row justify-content-center"><div class="col-lg-7">
<div class="card shadow">
  <div class="card-header text-center py-4" style="background:#1a2744;color:#fff">
    <i class="fas fa-balance-scale fa-3x mb-3 d-block" style="color:#c9a227"></i>
    <h3>Magistrate Court Lafia</h3><h5>Online Filing System — Installer</h5>
  </div>
  <div class="card-body p-4">
    <h5 class="mb-3">Installation Log</h5>
    <?php foreach ($log as [$type,$msg]): ?>
    <div class="d-flex align-items-start mb-2">
      <i class="fas fa-<?= $type==='ok'?'check-circle text-success':($type==='warn'?'exclamation-circle text-warning':'times-circle text-danger') ?> me-2 mt-1"></i>
      <span><?= htmlspecialchars($msg) ?></span>
    </div>
    <?php endforeach; ?>
    <hr>
    <?php if ($ok): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><strong>Installation Complete!</strong></div>
    <h6>Default Login Credentials (password: <code>Admin@123</code>)</h6>
    <table class="table table-bordered table-sm mb-4">
      <thead><tr><th>Role</th><th>Email</th><th>Password</th></tr></thead><tbody>
      <tr><td>Admin</td><td>admin@magistratelafia.gov.ng</td><td>Admin@123</td></tr>
      <tr><td>Judge</td><td>judge@magistratelafia.gov.ng</td><td>Admin@123</td></tr>
      <tr><td>Registrar</td><td>registrar@magistratelafia.gov.ng</td><td>Admin@123</td></tr>
      <tr><td>Lawyer</td><td>lawyer@magistratelafia.gov.ng</td><td>Admin@123</td></tr>
      </tbody></table>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><strong>Security Warning:</strong> Delete <code>install.php</code> immediately after installation. Change default passwords upon first login.</div>
    <a href="login.php" class="btn btn-primary btn-lg w-100"><i class="fas fa-sign-in-alt me-2"></i>Proceed to Login</a>
    <?php else: ?>
    <div class="alert alert-danger"><i class="fas fa-times-circle me-2"></i><strong>Installation encountered errors.</strong> Check credentials in <code>install.php</code> and ensure MySQL is running.</div>
    <?php endif; ?>
  </div>
</div></div></div></div></body></html>
