<?php
function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function flash_message() {
    $html = '';
    foreach (['success', 'error', 'info', 'warning'] as $type) {
        if (!empty($_SESSION[$type])) {
            $cls = $type === 'error' ? 'danger' : $type;
            $icon = ['success'=>'check-circle','error'=>'exclamation-circle','info'=>'info-circle','warning'=>'exclamation-triangle'][$type];
            $html .= '<div class="alert alert-' . $cls . ' alert-dismissible fade show d-flex align-items-center" role="alert">';
            $html .= '<i class="fas fa-' . $icon . ' me-2"></i>';
            $html .= h($_SESSION[$type]);
            $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            unset($_SESSION[$type]);
        }
    }
    return $html;
}

function generate_case_number($conn) {
    $year = date('Y');
    $stmt = $conn->prepare("SELECT COUNT(*) as cnt FROM cases WHERE YEAR(created_at) = ?");
    $stmt->bind_param("i", $year);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_assoc()['cnt'] + 1;
    return CASE_PREFIX . '/' . $year . '/' . str_pad($count, 4, '0', STR_PAD_LEFT);
}

function generate_receipt_number() {
    return 'RCP-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

function get_filing_fee($case_type, $conn) {
    $key = 'filing_fee_' . $case_type;
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res ? floatval($res['setting_value']) : 2500;
}

function get_setting($key, $conn, $default = '') {
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res ? $res['setting_value'] : $default;
}

function format_money($amount) {
    return '₦' . number_format($amount, 2);
}

function format_date($date) {
    if (!$date || $date === '0000-00-00') return 'N/A';
    return date('d M Y', strtotime($date));
}

function format_datetime($dt) {
    if (!$dt) return 'N/A';
    return date('d M Y, h:i A', strtotime($dt));
}

function format_time($t) {
    if (!$t) return 'N/A';
    return date('h:i A', strtotime($t));
}

function status_badge($status) {
    $map = [
        'filed'      => ['primary', 'file-alt'],
        'pending'    => ['warning', 'clock'],
        'active'     => ['info', 'play-circle'],
        'hearing'    => ['purple', 'gavel'],
        'judgement'  => ['dark', 'balance-scale'],
        'closed'     => ['success', 'check-circle'],
        'dismissed'  => ['danger', 'times-circle'],
        'appealed'   => ['secondary', 'redo'],
        'scheduled'  => ['primary', 'calendar'],
        'adjourned'  => ['warning', 'calendar-times'],
        'completed'  => ['success', 'check'],
        'cancelled'  => ['danger', 'ban'],
        'confirmed'  => ['success', 'check-circle'],
        'rejected'   => ['danger', 'times-circle'],
        'active'     => ['success', 'circle'],
        'inactive'   => ['secondary', 'circle'],
        'suspended'  => ['danger', 'ban'],
    ];
    $info = $map[$status] ?? ['secondary', 'circle'];
    $cls = $info[0] === 'purple' ? 'badge bg-purple' : 'badge bg-' . $info[0];
    return '<span class="' . $cls . '"><i class="fas fa-' . $info[1] . ' me-1"></i>' . ucfirst($status) . '</span>';
}

function priority_badge($priority) {
    $map = ['normal'=>'secondary','urgent'=>'warning','high'=>'danger'];
    $cls = $map[$priority] ?? 'secondary';
    return '<span class="badge bg-' . $cls . '">' . ucfirst($priority) . '</span>';
}

function role_badge($role) {
    $map = ['admin'=>'danger','judge'=>'dark','registrar'=>'primary','lawyer'=>'info','public'=>'secondary'];
    $cls = $map[$role] ?? 'secondary';
    return '<span class="badge bg-' . $cls . '">' . ucfirst($role) . '</span>';
}

function add_case_update($case_id, $text, $type, $user_id, $conn) {
    $stmt = $conn->prepare("INSERT INTO case_updates (case_id, update_type, update_text, updated_by) VALUES (?,?,?,?)");
    $stmt->bind_param("issi", $case_id, $type, $text, $user_id);
    return $stmt->execute();
}

function add_notification($user_id, $title, $message, $link, $type, $conn) {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, link, type) VALUES (?,?,?,?,?)");
    $stmt->bind_param("issss", $user_id, $title, $message, $link, $type);
    return $stmt->execute();
}

function notify_all_by_role($role, $title, $message, $link, $type, $conn) {
    $stmt = $conn->prepare("SELECT id FROM users WHERE role = ? AND status = 'active'");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach ($users as $u) {
        add_notification($u['id'], $title, $message, $link, $type, $conn);
    }
}

function upload_document($file, $case_id, $conn) {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_TYPES)) {
        return ['error' => 'File type not allowed. Allowed: ' . implode(', ', ALLOWED_TYPES)];
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['error' => 'File too large. Maximum size: 5MB'];
    }
    $filename = 'case_' . $case_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = UPLOAD_DIR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['error' => 'Failed to save file. Check upload directory permissions.'];
    }
    return ['success' => true, 'filename' => $filename, 'original' => $file['name'], 'size' => $file['size']];
}

function get_judges($conn) {
    $result = $conn->query("SELECT id, full_name FROM users WHERE role = 'judge' AND status = 'active' ORDER BY full_name");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function get_registrars($conn) {
    $result = $conn->query("SELECT id, full_name FROM users WHERE role = 'registrar' AND status = 'active' ORDER BY full_name");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function can_edit_case($role) {
    return in_array($role, ['admin', 'registrar']);
}

function can_manage_hearings($role) {
    return in_array($role, ['admin', 'registrar', 'judge']);
}

function can_process_payments($role) {
    return in_array($role, ['admin', 'registrar']);
}

function paginate($total, $per_page, $current_page) {
    $pages = ceil($total / $per_page);
    $offset = ($current_page - 1) * $per_page;
    return ['pages' => $pages, 'offset' => $offset, 'current' => $current_page];
}
