<?php
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_role(['admin','registrar'], '../dashboard.php');
$id     = intval($_GET['id']??0);
$action = $_GET['action']??'';
$csrf   = $_GET['csrf']??'';
$uid    = $_SESSION['user_id'];
if (!verify_csrf_token($csrf) || !in_array($action,['confirm','reject'])) {
    $_SESSION['error']='Invalid request.'; header('Location: index.php'); exit;
}
$stmt = $conn->prepare("SELECT p.*, c.case_number, c.filed_by FROM payments p JOIN cases c ON p.case_id=c.id WHERE p.id=?");
$stmt->bind_param("i",$id); $stmt->execute();
$pay = $stmt->get_result()->fetch_assoc();
if (!$pay) { $_SESSION['error']='Payment not found.'; header('Location: index.php'); exit; }
$new_status = $action==='confirm' ? 'confirmed' : 'rejected';
$upd = $conn->prepare("UPDATE payments SET status=?, processed_by=? WHERE id=?");
$upd->bind_param("sii", $new_status, $uid, $id);
$upd->execute();
if ($action==='confirm') {
    // Mark fee as paid if confirmed
    $us = $conn->prepare("UPDATE cases SET fee_paid=1 WHERE id=?");
    $us->bind_param("i", $pay['case_id']);
    $us->execute();
    add_case_update($pay['case_id'], "Filing fee payment of ".format_money($pay['amount'])." confirmed. Receipt: ".$pay['receipt_number'], 'Payment Confirmed', $uid, $conn);
    if ($pay['filed_by']) add_notification($pay['filed_by'],'Payment Confirmed',"Your payment of ".format_money($pay['amount'])." for case {$pay['case_number']} has been confirmed.","cases/view.php?id={$pay['case_id']}",'success',$conn);
    $_SESSION['success']='Payment confirmed successfully.';
} else {
    add_case_update($pay['case_id'], "Payment of ".format_money($pay['amount'])." rejected.", 'Payment Rejected', $uid, $conn);
    $_SESSION['error']='Payment rejected.';
}
header('Location: index.php'); exit;
