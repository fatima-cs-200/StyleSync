<?php
// ============================================================
// STYLESYNC — CART API
// File: api/cart.php
//
// All routes are PROTECTED (require JWT token)
//
// Routes:
//   GET    /api/cart.php         → Get user's cart with product details
//   POST   /api/cart.php         → Add item to cart
//   PUT    /api/cart.php?id=1    → Update item quantity (cart row id)
//   DELETE /api/cart.php?id=1    → Remove item from cart (cart row id)
//   DELETE /api/cart.php?action=clear → Clear entire cart
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';
require_once __DIR__ . '/../utils/jwt.php';
require_once __DIR__ . '/../utils/validator.php';

setCORSHeaders();

$auth   = requireAuth(); // All cart endpoints need auth
$userId = $auth['user_id'];
$db     = Database::getInstance()->getConnection();
$method = getMethod();
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action = $_GET['action'] ?? '';

// ── HELPER: Get full cart with totals ────────────────────
function getCartWithTotals(PDO $db, int $userId): array {
    $stmt = $db->prepare("
        SELECT
            c.id         AS cart_id,
            c.quantity,
            p.id         AS product_id,
            p.name,
            p.price,
            p.image,
            p.type,
            p.color,
            (c.quantity * p.price) AS subtotal
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
        ORDER BY c.id DESC
    ");
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll();

    $total     = array_sum(array_column($items, 'subtotal'));
    $itemCount = array_sum(array_column($items, 'quantity'));

    return [
        'items'           => $items,
        'item_count'      => $itemCount,
        'subtotal'        => round($total, 2),
        'free_shipping'   => $total >= 50,
        'shipping_left'   => max(0, round(50 - $total, 2)),
        'estimated_total' => round($total >= 50 ? $total : $total + 5.99, 2),
    ];
}

switch ($method) {

    // ── GET CART ─────────────────────────────────────────
    case 'GET':
        sendSuccess(getCartWithTotals($db, $userId), 'Cart retrieved.');

    // ── ADD TO CART ───────────────────────────────────────
    case 'POST':
        $body = getRequestBody();

        $v = Validator::make($body)
            ->required('product_id', 'Product ID')
            ->numeric('product_id',  'Product ID');

        if ($v->fails()) sendError('Validation failed.', 422, $v->getErrors());

        $productId = (int)$body['product_id'];
        $quantity  = max(1, (int)($body['quantity'] ?? 1));

        // Verify product exists
        $stmt = $db->prepare("SELECT id, name, price FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) sendError('Product not found.', 404);

        // Check if already in cart
        $stmt = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        $existing = $stmt->fetch();

        if ($existing) {
            // Update quantity
            $newQty = $existing['quantity'] + $quantity;
            $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?")->execute([$newQty, $existing['id']]);
            $msg = "Quantity updated for '{$product['name']}'.";
        } else {
            // Insert new item
            $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)")
               ->execute([$userId, $productId, $quantity]);
            $msg = "'{$product['name']}' added to cart.";
        }

        sendSuccess(getCartWithTotals($db, $userId), $msg);

    // ── UPDATE CART ITEM QTY ──────────────────────────────
    case 'PUT':
        if (!$id) sendError('Cart item ID required.', 400);

        $body = getRequestBody();
        $v = Validator::make($body)
            ->required('quantity', 'Quantity')
            ->numeric('quantity',  'Quantity')
            ->min('quantity', 1,   'Quantity');

        if ($v->fails()) sendError('Validation failed.', 422, $v->getErrors());

        // Ensure this cart item belongs to this user
        $stmt = $db->prepare("SELECT id FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        if (!$stmt->fetch()) sendError('Cart item not found.', 404);

        $db->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?")
           ->execute([(int)$body['quantity'], $id, $userId]);

        sendSuccess(getCartWithTotals($db, $userId), 'Cart item updated.');

    // ── REMOVE FROM CART ──────────────────────────────────
    case 'DELETE':
        // Clear entire cart
        if ($action === 'clear') {
            $db->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);
            sendSuccess(['items' => [], 'item_count' => 0, 'subtotal' => 0], 'Cart cleared.');
        }

        if (!$id) sendError('Cart item ID required.', 400);

        $stmt = $db->prepare("SELECT id FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        if (!$stmt->fetch()) sendError('Cart item not found.', 404);

        $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
        sendSuccess(getCartWithTotals($db, $userId), 'Item removed from cart.');

    default:
        sendError('Method not allowed.', 405);
}
