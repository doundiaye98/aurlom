<?php
require_once __DIR__ . '/includes/init.php';
require_login();

$userId = (int) current_user()['id'];

$userStmt = db()->prepare(
    'SELECT id, name, email, role, admin_note, created_at
     FROM users
     WHERE id = ?'
);
$userStmt->execute(array($userId));
$profile = $userStmt->fetch();

if (!$profile) {
    http_response_code(404);
    exit('Compte introuvable.');
}

$orderStmt = db()->prepare(
    'SELECT id, customer_name, email, phone, address, city, total, status, created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY id DESC'
);
$orderStmt->execute(array($userId));
$orders = $orderStmt->fetchAll();

$itemStmt = db()->prepare(
    'SELECT product_id, product_name, price, quantity
     FROM order_items
     WHERE order_id = ?
     ORDER BY id'
);
foreach ($orders as &$order) {
    $itemStmt->execute(array($order['id']));
    $order['items'] = $itemStmt->fetchAll();
}
unset($order);

$reviewStmt = db()->prepare(
    'SELECT r.id, r.product_id, p.name AS product_name, r.rating, r.comment, r.is_published, r.created_at
     FROM reviews r
     JOIN products p ON p.id = r.product_id
     WHERE r.user_id = ?
     ORDER BY r.id DESC'
);
$reviewStmt->execute(array($userId));
$reviews = $reviewStmt->fetchAll();

$export = array(
    'exported_at' => date(DATE_ATOM),
    'service' => SHOP_NAME,
    'profile' => $profile,
    'orders' => $orders,
    'reviews' => $reviews,
);

$json = json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json === false) {
    http_response_code(500);
    exit('Impossible de générer l’export.');
}

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="teranga-tech-donnees-' . date('Y-m-d') . '.json"');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
echo $json;
