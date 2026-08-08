<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_login('../login.php');
$role    = $_SESSION['user_role'];
$uid     = $_SESSION['user_id'];
$case_id = intval($_GET['case_id']??0);
$errors  = [];
$page_title = 'Upload Document';
$base_path  = '../';

// Verify case access
$stmt = $conn->prepare("SELECT id, case_number, case_title, filed_by FROM cases WHERE id=?");
$stmt->bind_param("i",$case_id); $stmt->execute();
$case = $stmt->get_result()->fetch_assoc();
if (!$case) { $_SESSION['error']='Case not found.'; header('Location: ../cases/index.php'); exit; }
if (in_array($role,['lawyer','public']) && $case['filed_by']!=$uid) {
    $_SESSION['error']='Access denied.'; header('Location: ../cases/index.php'); exit;
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!verify_csrf_token($_POST['csrf_token']??'')) {
        $errors[] = 'Invalid request token.';
    } elseif (empty($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Please select a file to upload.';
    } else {
        $doc_name = trim($_POST['document_name'] ?? pathinfo($_FILES['document']['name'], PATHINFO_FILENAME));
        $doc_type = trim($_POST['document_type'] ?? '');
        $desc     = trim($_POST['description'] ?? '');
        if (empty($doc_name)) $errors[] = 'Document name is required.';
        if (empty($errors)) {
            $result = upload_document($_FILES['document'], $case_id, $conn);
            if (isset($result['error'])) {
                $errors[] = $result['error'];
            } else {
                $stmt = $conn->prepare("INSERT INTO case_documents (case_id, document_name, document_type, original_name, file_path, file_size, description, uploaded_by) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->bind_param("issssssi", $case_id, $doc_name, $doc_type, $result['original'], $result['filename'], $result['size'], $desc, $uid);
                if ($stmt->execute()) {
                    add_case_update($case_id, "Document uploaded: '$doc_name' by " . $_SESSION['user_name'], 'Document', $uid, $conn);
                    $_SESSION['success'] = "Document '$doc_name' uploaded successfully.";
                    header("Location: ../cases/view.php?id=$case_id"); exit;
                } else { $errors[]='Failed to save document record.'; }
            }
        }
    }
}

include '../includes/header.php';
?>
<div class="content-area">
  <div class="page-header">
    <div><h1 class="page-title"><i class="fas fa-upload me-2"></i>Upload Document</h1>
    <p class="page-sub">Case: <?= h($case['case_number']) ?> — <?= h($case['case_title']) ?></p></div>
    <a href="../cases/view.php?id=<?= $case_id ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back to Case</a>
  </div>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <div class="row justify-content-center">
    <div class="col-lg-6">
      <div class="content-card">
        <div class="card-header-custom"><h5 class="card-title-custom"><i class="fas fa-file-upload me-2"></i>Document Details</h5></div>
        <form method="POST" enctype="multipart/form-data" class="p-4">
          <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
          <div class="mb-3">
            <label class="form-label">Document Name <span class="text-danger">*</span></label>
            <input type="text" name="document_name" class="form-control" placeholder="e.g. Statement of Claim" value="<?= h($_POST['document_name']??'') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Document Type</label>
            <select name="document_type" class="form-select">
              <option value="">-- Select Type --</option>
              <?php foreach (['Writ of Summons','Statement of Claim','Statement of Defence','Affidavit','Exhibit','Court Order','Motion','Witness Statement','Evidence','Other'] as $dt): ?>
              <option value="<?= $dt ?>"><?= $dt ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Select File <span class="text-danger">*</span></label>
            <div class="upload-dropzone" id="dropzone">
              <i class="fas fa-cloud-upload-alt fa-3x mb-3 text-muted"></i>
              <p class="mb-2">Drag & drop file here or click to browse</p>
              <p class="text-muted small mb-3">Allowed: PDF, DOC, DOCX, JPG, PNG — Max 5MB</p>
              <input type="file" name="document" id="fileInput" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" onchange="showFileName(this)" required>
              <label for="fileInput" class="btn btn-outline-primary">Choose File</label>
              <div id="fileName" class="mt-2 text-success"></div>
            </div>
          </div>
          <div class="mb-4">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="3" placeholder="Brief description of this document..."><?= h($_POST['description']??'') ?></textarea>
          </div>
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-gold flex-fill"><i class="fas fa-upload me-2"></i>Upload Document</button>
            <a href="../cases/view.php?id=<?= $case_id ?>" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
function showFileName(input) {
  const el = document.getElementById('fileName');
  el.textContent = input.files[0] ? '✓ ' + input.files[0].name : '';
}
</script>
<?php include '../includes/footer.php'; ?>
