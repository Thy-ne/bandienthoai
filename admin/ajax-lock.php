<?php
// ajax-lock.php — nằm trong admin/, cùng thư mục với khach-hang.php
ob_start();
session_start();
require_once '../includes/db.php';

ob_clean();
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$action = $_POST['action'] ?? '';
$ma_kh  = intval($_POST['ma_kh'] ?? 0);

if ($ma_kh <= 0 || !in_array($action, ['lock', 'unlock'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid params']);
    exit;
}

try {
    $db     = get_db();
    $status = ($action === 'lock') ? 1 : 0;  // tinyint(1): 1=khóa, 0=hoạt động

    $stmt = $db->prepare("UPDATE khach_hang SET trang_thai = ? WHERE ma_kh = ?");
    $stmt->bind_param("ii", $status, $ma_kh);  // "ii" = 2 số nguyên

    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $db->error]);
    }
    $stmt->close();
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
exit;