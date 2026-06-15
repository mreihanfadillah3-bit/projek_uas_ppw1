<?php
// php/wishlist_action.php — AJAX handler untuk wishlist
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success'=>false,'message'=>'Silakan login terlebih dahulu.']);
    exit;
}

$input  = json_decode(file_get_contents('php://input'), true);
$gameId = (int)($input['game_id'] ?? 0);
$uid    = $_SESSION['user_id'];
$pdo    = getDB();

if (!$gameId) { echo json_encode(['success'=>false,'message'=>'Game tidak valid.']); exit; }

// Cek apakah sudah di wishlist
$check = $pdo->prepare("SELECT wishlist_id FROM wishlist WHERE user_id=? AND game_id=?");
$check->execute([$uid, $gameId]);
$existing = $check->fetch();

if ($existing) {
    $pdo->prepare("DELETE FROM wishlist WHERE wishlist_id=?")->execute([$existing['wishlist_id']]);
    echo json_encode(['success'=>true,'action'=>'removed','message'=>'Game dihapus dari wishlist.']);
} else {
    $pdo->prepare("INSERT INTO wishlist (user_id,game_id) VALUES (?,?)")->execute([$uid,$gameId]);
    echo json_encode(['success'=>true,'action'=>'added','message'=>'Game ditambahkan ke wishlist! ❤️']);
}
