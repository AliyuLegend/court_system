<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_login('../login.php');
$id   = intval($_GET['id']??0);
$role = $_SESSION['user_role'];
$uid  = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT d.*, c.filed_by FROM case_documents d JOIN cases c ON d.case_id=c.id WHERE d.id=?");
$stmt->bind_param("i",$id); $stmt->execute();
$doc = $stmt->get_result()->fetch_assoc();
if (!$doc) { die('Document not found.'); }
if (in_array($role,['lawyer','public']) && $doc['filed_by']!=$uid) { die('Access denied.'); }

$filepath = UPLOAD_DIR . $doc['file_path'];
if (!file_exists($filepath)) { die('File not found on server.'); }

$ext   = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
$mimes = ['pdf'=>'application/pdf','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
$mime  = $mimes[$ext] ?? 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . $doc['original_name'] . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: private, max-age=0, must-revalidate');
readfile($filepath);
exit;
