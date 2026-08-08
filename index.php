<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$page_title = 'Welcome';
$base_path = '';
include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
  <div class="hero-overlay"></div>
  <div class="container position-relative">
    <div class="row justify-content-center text-center">
      <div class="col-lg-8">
        <div class="hero-badge mb-3"><i class="fas fa-balance-scale me-2"></i>Official Court Filing Portal</div>
        <h1 class="hero-title">Magistrate Court Lafia</h1>
        <h2 class="hero-subtitle">Online Court Proceeding Filing System</h2>
        <p class="hero-desc">File court cases, track proceedings, schedule hearings, and manage legal documents — all from one secure, digital platform. Serving Lafia, Nasarawa State, Nigeria.</p>
        <div class="hero-actions d-flex justify-content-center gap-3 flex-wrap">
          <a href="register.php" class="btn btn-gold btn-lg"><i class="fas fa-user-plus me-2"></i>File a Case Online</a>
          <a href="login.php" class="btn btn-outline-light btn-lg"><i class="fas fa-sign-in-alt me-2"></i>Login to Portal</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
  <div class="container">
    <div class="row g-4 justify-content-center">
      <?php
      $stats = [
          ['icon'=>'folder-open','label'=>'Cases Filed','query'=>"SELECT COUNT(*) c FROM cases"],
          ['icon'=>'gavel','label'=>'Hearings Held','query'=>"SELECT COUNT(*) c FROM hearings WHERE status='completed'"],
          ['icon'=>'users','label'=>'Registered Users','query'=>"SELECT COUNT(*) c FROM users WHERE status='active'"],
          ['icon'=>'check-circle','label'=>'Cases Resolved','query'=>"SELECT COUNT(*) c FROM cases WHERE status IN ('closed','judgement')"],
      ];
      foreach ($stats as $s):
          $res = $conn->query($s['query']);
          $count = $res ? $res->fetch_assoc()['c'] : 0;
      ?>
      <div class="col-6 col-md-3">
        <div class="stat-card">
          <div class="stat-icon"><i class="fas fa-<?= $s['icon'] ?>"></i></div>
          <div class="stat-number"><?= number_format($count) ?></div>
          <div class="stat-label"><?= $s['label'] ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Services Section -->
<section class="services-section py-5">
  <div class="container">
    <div class="section-header text-center mb-5">
      <span class="section-tag">What We Offer</span>
      <h2 class="section-title">Court Services Available Online</h2>
      <p class="section-desc">Our digital platform brings the magistrate court closer to the people of Lafia and Nasarawa State</p>
    </div>
    <div class="row g-4">
      <?php $services = [
        ['icon'=>'file-alt','color'=>'primary','title'=>'Case Filing','desc'=>'File civil, criminal, family, commercial, and land cases online without visiting the court.'],
        ['icon'=>'gavel','color'=>'gold','title'=>'Hearing Scheduling','desc'=>'View and receive notifications for scheduled court hearings and adjournments.'],
        ['icon'=>'file-pdf','color'=>'danger','title'=>'Document Upload','desc'=>'Upload supporting legal documents, evidence, and case files securely online.'],
        ['icon'=>'search','color'=>'info','title'=>'Case Tracking','desc'=>'Track your case status in real-time from filing to judgment.'],
        ['icon'=>'money-bill','color'=>'success','title'=>'Filing Fees','desc'=>'View filing fee schedules and confirm payments through the system.'],
        ['icon'=>'bell','color'=>'warning','title'=>'Notifications','desc'=>'Receive instant updates on case status changes, hearings, and court orders.'],
      ]; foreach ($services as $s): ?>
      <div class="col-md-4">
        <div class="service-card">
          <div class="service-icon service-icon-<?= $s['color'] ?>"><i class="fas fa-<?= $s['icon'] ?>"></i></div>
          <h5 class="service-title"><?= $s['title'] ?></h5>
          <p class="service-desc"><?= $s['desc'] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- How It Works -->
<section class="how-section py-5">
  <div class="container">
    <div class="section-header text-center mb-5">
      <span class="section-tag">Process</span>
      <h2 class="section-title">How To File a Case</h2>
    </div>
    <div class="row g-4 justify-content-center">
      <?php $steps = [
        ['num'=>'01','title'=>'Register Account','desc'=>'Create your account as a lawyer or public user on the portal.'],
        ['num'=>'02','title'=>'Complete Case Form','desc'=>'Fill in all details about your case: parties, case type, and description.'],
        ['num'=>'03','title'=>'Upload Documents','desc'=>'Attach relevant legal documents and evidence to support your case.'],
        ['num'=>'04','title'=>'Pay Filing Fee','desc'=>'Pay the applicable filing fee and get your receipt confirmation.'],
        ['num'=>'05','title'=>'Track Your Case','desc'=>'Monitor hearing dates, updates, and receive notifications in real-time.'],
      ]; foreach ($steps as $i => $step): ?>
      <div class="col-md-4 col-lg">
        <div class="step-card">
          <div class="step-number"><?= $step['num'] ?></div>
          <h6 class="step-title"><?= $step['title'] ?></h6>
          <p class="step-desc"><?= $step['desc'] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA Section -->
<section class="cta-section py-5">
  <div class="container">
    <div class="cta-card text-center">
      <h3 class="cta-title">Ready to File Your Case?</h3>
      <p class="cta-desc">Join hundreds of legal practitioners and citizens using the Magistrate Court Lafia online filing system.</p>
      <div class="d-flex justify-content-center gap-3 flex-wrap">
        <a href="register.php" class="btn btn-gold btn-lg"><i class="fas fa-user-plus me-2"></i>Register Now</a>
        <a href="login.php" class="btn btn-outline-light btn-lg"><i class="fas fa-sign-in-alt me-2"></i>Already Registered? Login</a>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
