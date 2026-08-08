<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin'], '../dashboard.php');
$id     = intval($_GET['id']??0);
$action = $_GET['action']??'';
$csrf   = $_GET['csrf']??'';
if (!verify_csrf_token($csrf) || !in_array($action,['activate','suspend'])) {
    $_SESSION['error']='Invalid request.'; header('Location: users.php'); exit;
}
if ($id === intval($_SESSION['user_id'])) {
    $_SESSION['error']='You cannot change your own account status.'; header('Location: users.php'); exit;
}
$new_status = $action==='activate' ? 'active' : 'suspended';
$stmt = $conn->prepare("UPDATE users SET status=? WHERE id=?");
$stmt->bind_param("si",$new_status,$id); $stmt->execute();
$_SESSION['success'] = 'User '.($action==='activate'?'activated':'suspended').' successfully.';
header('Location: users.php'); exit;
