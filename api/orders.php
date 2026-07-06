<?php
// ============================================================
// STYLESYNC — ORDERS API
// File: api/orders.php
//
// All routes PROTECTED (require JWT token)
//
// Routes:
//   GET  /api/orders.php         → Get all orders for logged-in user
//   GET  /api/orders.php?id=1    → Get single order with items
//   POST /api/orders.php         → Place new order (from cart)
//   PUT  /api/orders.php?id=1    → Update order status (admin use)
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';
require_once __DIR__ . '/../utils/jwt.php';
require_once __DIR__ . '/../utils/validator.php';

setCORSHeaders();

$auth   = requireAuth();
$userId = $auth['user_id'];
$db     = Database::getInstance()->getConnection();
$method = getMethod();
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {

    // ── GET ORDERS ────────────────────────────────────────
    case 'GET':
        if ($id) {
            // Single order — verify it belongs to user
            $stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            $order = $stmt->fetch();
            if (!$order) sendError('Order not found.', 404);

            // Get order items with product details
            $stmt = $db->prepare("
                SELECT
                    oi.id, oi.quantity, oi.price,
                    p.id   AS product_id,
                    p.name AS product_name,
                    p.image,
                    p.type,
                    p.color,
                    (oi.quantity * oi.price) AS item_total
                FROM order_items oi
                JOIN products p ON oi.product_id = p.id
                WHERE oi.order_id = ?
            ");
            $stmt->execute([$id]);
            $order['items'] = $stmt->fetchAll();
            $order['item_count'] = array_sum(array_column($order['items'], 'quantity'));

            sendSuccess($order);
        }

        // All orders for user
        $stmt = $db->prepare("
            SELECT
                o.id, o.total_price, o.status, o.created_at,
                COUNT(oi.id) AS item_types,
                SUM(oi.quantity) AS total_items
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.user_id = ?
            GROUP BY o.id
            ORDER BY o.created_at DESC
        ");
        $stmt->execute([$userId]);
        sendSuccess($stmt->fetchAll(), 'Orders retrieved.');

    // ── PLACE ORDER (Checkout from cart) ──────────────────
    case 'POST':
        $body = getRequestBody();

        // Get cart items
        $stmt = $db->prepare("
            SELECT c.quantity, p.id AS product_id, p.price, p.name
            FROM cart c
            JOIN products p ON c.product_id = p.id
            WHERE c.user_id = ?
        ");
        $stmt->execute([$userId]);
        $cartItems = $stmt->fetchAll();

        if (empty($cartItems)) {
            sendError('Your cart is empty. Add items before placing an order.', 400);
        }

        // Calculate total
        $total = 0;
        foreach ($cartItems as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        // Optional: apply shipping
        $shipping = $total >= 50 ? 0 : 5.99;
        $grandTotal = round($total + $shipping, 2);

        // Start transaction for atomicity
        $db->beginTransaction();

        try {
            // Create order
            $stmt = $db->prepare("
                INSERT INTO orders (user_id, total_price, status, shipping_address, payment_method)
                VALUES (?, ?, 'pending', ?, ?)
            ");
            $stmt->execute([
                $userId,
                $grandTotal,
                sanitize($body['shipping_address'] ?? 'Not provided'),
                sanitize($body['payment_method']   ?? 'card'),
            ]);
            $orderId = $db->lastInsertId();

            // Create order items
            $insertItem = $db->prepare("
                INSERT INTO order_items (order_id, product_id, quantity, price)
                VALUES (?, ?, ?, ?)
            ");
            foreach ($cartItems as $item) {
                $insertItem->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
            }

            // Clear cart after successful order
            $db->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$userId]);

            $db->commit();

            // Build response
            $stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            $order['items'] = $cartItems;
            $order['item_count'] = array_sum(array_column($cartItems, 'quantity'));

            sendSuccess($order, 'Order placed successfully! 🎉', 201);

        } catch (Exception $e) {
            $db->rollBack();
            sendError('Failed to place order. Please try again. ' . $e->getMessage(), 500);
        }

    // ── UPDATE ORDER STATUS ───────────────────────────────
    case 'PUT':
        $auth2 = requireAuth(); // Double-check auth
        if (!$id) sendError('Order ID required.', 400);

        $body = getRequestBody();
        $validStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

        if (empty($body['status']) || !in_array($body['status'], $validStatuses)) {
            sendError('Invalid status. Must be: ' . implode(', ', $validStatuses), 422);
        }

        $stmt = $db->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        if (!$stmt->fetch()) sendError('Order not found.', 404);

        $db->prepare("UPDATE orders SET status = ? WHERE id = ?")->execute([$body['status'], $id]);
        sendSuccess(['order_id' => $id, 'status' => $body['status']], 'Order status updated.');

    default:
        sendError('Method not allowed.', 405);
}
