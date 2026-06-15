<?php
// php/cart_action.php — AJAX handler untuk keranjang belanja
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.', 'redirect' => SITE_URL . '/login.php']);
    exit;
}

$input  = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';
$uid    = $_SESSION['user_id'];
$pdo    = getDB();

function cartCount($pdo, $uid): int {
    $s = $pdo->prepare("SELECT COUNT(*) FROM shopping_carts WHERE user_id=?");
    $s->execute([$uid]);
    return (int)$s->fetchColumn();
}

function cartTotal($pdo, $uid): float {
    $s = $pdo->prepare("
        SELECT COALESCE(SUM(
            CASE WHEN g.discount>0 AND (g.discount_end_date IS NULL OR g.discount_end_date>NOW())
                 THEN ROUND(g.price*(1-g.discount/100),2)
                 ELSE g.price END
        ),0)
        FROM shopping_carts sc
        JOIN game g ON g.game_id=sc.game_id
        WHERE sc.user_id=?
    ");
    $s->execute([$uid]);
    return (float)$s->fetchColumn();
}

if ($action === 'add') {
    $gameId = (int)($input['game_id'] ?? 0);
    if (!$gameId) { echo json_encode(['success'=>false,'message'=>'Game tidak valid.']); exit; }

    // Cek apakah sudah punya
    $own = $pdo->prepare("SELECT COUNT(*) FROM libraries WHERE user_id=? AND game_id=?");
    $own->execute([$uid, $gameId]);
    if ($own->fetchColumn()) {
        echo json_encode(['success'=>false,'message'=>'Game ini sudah ada di library-mu!']);
        exit;
    }

    // Cek apakah sudah di cart
    $check = $pdo->prepare("SELECT COUNT(*) FROM shopping_carts WHERE user_id=? AND game_id=?");
    $check->execute([$uid, $gameId]);
    if ($check->fetchColumn()) {
        echo json_encode(['success'=>false,'message'=>'Game sudah ada di keranjang.', 'cart_count'=>cartCount($pdo,$uid)]);
        exit;
    }

    // Cek game ada
    $g = $pdo->prepare("SELECT game_id, game_title FROM game WHERE game_id=? AND is_active=1");
    $g->execute([$gameId]);
    $game = $g->fetch();
    if (!$game) { echo json_encode(['success'=>false,'message'=>'Game tidak ditemukan.']); exit; }

    $pdo->prepare("INSERT INTO shopping_carts (user_id,game_id) VALUES (?,?)")->execute([$uid,$gameId]);
    echo json_encode([
        'success'    => true,
        'message'    => $game['game_title'] . ' ditambahkan ke keranjang!',
        'cart_count' => cartCount($pdo,$uid),
        'cart_total' => cartTotal($pdo,$uid),
    ]);

} elseif ($action === 'remove') {
    $cartId = (int)($input['cart_id'] ?? 0);
    $pdo->prepare("DELETE FROM shopping_carts WHERE cart_id=? AND user_id=?")->execute([$cartId,$uid]);
    echo json_encode([
        'success'    => true,
        'message'    => 'Game dihapus dari keranjang.',
        'cart_count' => cartCount($pdo,$uid),
        'cart_total' => cartTotal($pdo,$uid),
    ]);

} else {
    echo json_encode(['success'=>false,'message'=>'Aksi tidak dikenali.']);
}
