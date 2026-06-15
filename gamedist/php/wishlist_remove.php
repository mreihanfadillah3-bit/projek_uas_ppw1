<?php
// php/wishlist_remove.php
require_once __DIR__ . '/../config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }
$input = json_decode(file_get_contents('php://input'), true);
$wid   = (int)($input['wishlist_id'] ?? 0);
$uid   = $_SESSION['user_id'];
$pdo   = getDB();
$pdo->prepare("DELETE FROM wishlist WHERE wishlist_id=? AND user_id=?")->execute([$wid,$uid]);
echo json_encode(['success'=>true]);
