<?php
// ============================================================
// STYLESYNC — WISHLIST API
// File: api/wishlist.php
//
// All routes PROTECTED
//
// Routes:
//   GET    /api/wishlist.php         → Get user's wishlist
//   POST   /api/wishlist.php         → Add product to wishlist
//   DELETE /api/wishlist.php?id=1    → Remove from wishlist (product_id)
//   GET    /api/wishlist.php?action=check&product_id=1 → Check if wishlisted
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';
require_once __DIR__ . '/../utils/jwt.php';

setCORSHeaders();

$auth      = requireAuth();
$userId    = $auth['user_id'];
$db        = Database::getInstance()->getConnection();
$method    = getMethod();
$productId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action    = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        // Check specific product
        if ($action === 'check' && isset($_GET['product_id'])) {
            $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$userId, (int)$_GET['product_id']]);
            sendSuccess(['wishlisted' => (bool)$stmt->fetch()]);
        }

        // Full wishlist
        $stmt = $db->prepare("
            SELECT w.id AS wishlist_id, w.created_at AS added_at, p.*
            FROM wishlist w
            JOIN products p ON w.product_id = p.id
            WHERE w.user_id = ?
            ORDER BY w.created_at DESC
        ");
        $stmt->execute([$userId]);
        sendSuccess(['wishlist' => $stmt->fetchAll(), 'total' => $stmt->rowCount()]);

    case 'POST':
        $body = getRequestBody();
        if (empty($body['product_id'])) sendError('Product ID required.', 400);
        $pid = (int)$body['product_id'];

        // Check product exists
        $stmt = $db->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$pid]);
        if (!$stmt->fetch()) sendError('Product not found.', 404);

        // Check already wishlisted
        $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $pid]);
        if ($stmt->fetch()) sendError('Product already in wishlist.', 409);

        $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)")->execute([$userId, $pid]);
        sendSuccess(['product_id' => $pid], 'Added to wishlist.', 201);

    case 'DELETE':
        if (!$productId) sendError('Product ID required.', 400);
        $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?")->execute([$userId, $productId]);
        sendSuccess(null, 'Removed from wishlist.');

    default:
        sendError('Method not allowed.', 405);
}
