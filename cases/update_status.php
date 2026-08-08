<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin','registrar','judge'], '../dashboard.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $_SESSION['error'] = 'Invalid request.'; header('Location: index.php'); exit;
}

$case_id = intval($_POST['case_id'] ?? 0);
$status  = $_POST['status'] ?? '';
$note    = trim($_POST['note'] ?? '');
$verdict = trim($_POST['verdict'] ?? '');
$verdict_date = $_POST['verdict_date'] ?? null;
$uid     = $_SESSION['user_id'];

$valid_statuses = ['filed','pending','active','hearing','judgement','closed','dismissed','appealed'];
if (!in_array($status, $valid_statuses)) {
    $_SESSION['error'] = 'Invalid status.'; header("Location: view.php?id=$case_id"); exit;
}

// Get current case
$stmt = $conn->prepare("SELECT case_number, status FROM cases WHERE id=?");
$stmt->bind_param("i",$case_id); $stmt->execute();
$case = $stmt->get_result()->fetch_assoc();
if (!$case) { $_SESSION['error'] = 'Case not found.'; header('Location: index.php'); exit; }

$old_status = $case['status'];

// Update
if ($verdict && can_edit_case($_SESSION['user_role'])) {
    $stmt = $conn->prepare("UPDATE cases SET status=?, court_verdict=?, verdict_date=? WHERE id=?");
    $verdict_date_param = $verdict_date ?: null;
    $stmt->bind_param("sssi", $status, $verdict, $verdict_date_param, $case_id);
} else {
    $stmt = $conn->prepare("UPDATE cases SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $case_id);
}
$stmt->execute();

$log = "Status changed from '$old_status' to '$status' by " . $_SESSION['user_name'];
if ($note) $log .= ". Note: $note";
add_case_update($case_id, $log, 'Status Update', $uid, $conn);

// Notify filer
$f = $conn->prepare("SELECT filed_by FROM cases WHERE id=?");
$f->bind_param("i",$case_id); $f->execute();
$filer_id = $f->get_result()->fetch_assoc()['filed_by'];
if ($filer_id) add_notification($filer_id, 'Case Status Updated', "Your case {$case['case_number']} status changed to " . strtoupper($status) . ".", "cases/view.php?id=$case_id", 'info', $conn);

$_SESSION['success'] = "Case status updated to " . ucfirst($status) . " successfully.";
header("Location: view.php?id=$case_id");
exit;
