<?php
// ============================================================
// STYLESYNC — PRODUCTS API
// File: api/products.php
//
// Routes:
//   GET    /api/products.php              → Get all products (with filters)
//   GET    /api/products.php?id=1         → Get single product
//   POST   /api/products.php              → Create product (admin)
//   PUT    /api/products.php?id=1         → Update product (admin)
//   DELETE /api/products.php?id=1         → Delete product (admin)
//   GET    /api/products.php?action=recommend&id=1 → AI recommendations
//
// Query Params for GET all:
//   ?color=black  ?occasion=formal  ?type=shoes  ?search=dress
//   ?sort=price_asc|price_desc|popular|newest
//   ?page=1&limit=12
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';
require_once __DIR__ . '/../utils/jwt.php';
require_once __DIR__ . '/../utils/validator.php';

setCORSHeaders();

$db     = Database::getInstance()->getConnection();
$method = getMethod();
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$action = $_GET['action'] ?? '';

// ── COLOR HARMONY MATRIX ─────────────────────────────────
// Used for AI recommendations
$colorHarmony = [
    'black'  => ['white','gold','silver','red','beige','navy'],
    'white'  => ['black','navy','gold','silver','blue','beige'],
    'red'    => ['black','white','gold','beige','navy'],
    'blue'   => ['white','silver','navy','beige','black'],
    'navy'   => ['white','gold','beige','silver','black','blue'],
    'beige'  => ['navy','brown','gold','white','black','green'],
    'pink'   => ['white','silver','gold','beige','navy'],
    'green'  => ['beige','brown','white','gold','navy'],
    'brown'  => ['beige','gold','white','green','navy'],
    'gold'   => ['black','white','navy','beige','brown','red'],
    'silver' => ['black','white','navy','blue','pink'],
];

// ── AI RECOMMENDATIONS ────────────────────────────────────
if ($action === 'recommend' && $method === 'GET') {
    if (!$id) sendError('Product ID required for recommendations.', 400);

    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $base = $stmt->fetch();
    if (!$base) sendError('Product not found.', 404);

    $baseColor  = $base['color']  ?? 'black';
    $baseType   = $base['type']   ?? 'clothing';
    $baseOcc    = $base['occasions'] ?? '';

    // Get products of complementary types
    $targetTypes = match($baseType) {
        'clothing' => ['shoes', 'jewelry'],
        'shoes'    => ['clothing', 'jewelry'],
        'jewelry'  => ['clothing', 'shoes'],
        default    => ['shoes', 'jewelry'],
    };

    $placeholders = implode(',', array_fill(0, count($targetTypes), '?'));
    $stmt = $db->prepare("SELECT * FROM products WHERE type IN ($placeholders) AND id != ?");
    $stmt->execute([...$targetTypes, $id]);
    $candidates = $stmt->fetchAll();

    // Score each candidate
    $harmonicColors = $colorHarmony[$baseColor] ?? [];
    $baseOccArr = array_map('trim', explode(',', $baseOcc));

    $scored = array_map(function($p) use ($harmonicColors, $baseColor, $baseOccArr) {
        $score = 55;
        $pColor = $p['color'] ?? '';
        $pOccArr = array_map('trim', explode(',', $p['occasions'] ?? ''));

        if (in_array($pColor, $harmonicColors)) $score += 28;
        elseif ($pColor === $baseColor)          $score += 12;

        $commonOcc = count(array_intersect($baseOccArr, $pOccArr));
        $score += $commonOcc * 9;
        $score += min(floor(($p['popularity'] ?? 80) / 14), 10);

        return [...$p, 'ai_score' => min($score, 99)];
    }, $candidates);

    usort($scored, fn($a, $b) => $b['ai_score'] - $a['ai_score']);

    // Group by type
    $grouped = [];
    foreach ($scored as $item) {
        $grouped[$item['type']][] = $item;
    }

    sendSuccess([
        'base_product'   => $base,
        'recommendations'=> $grouped,
        'total'          => count($scored),
    ], 'AI recommendations generated.');
}

switch ($method) {

    // ── GET ALL / SINGLE ──────────────────────────────────
    case 'GET':
        if ($id) {
            // Single product
            $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $product = $stmt->fetch();
            if (!$product) sendError('Product not found.', 404);
            sendSuccess($product);
        }

        // Build dynamic query with filters
        $where  = ['1=1'];
        $params = [];

        if (!empty($_GET['color'])) {
            $where[] = 'color = ?';
            $params[] = sanitize($_GET['color']);
        }
        if (!empty($_GET['type'])) {
            $where[] = 'type = ?';
            $params[] = sanitize($_GET['type']);
        }
        if (!empty($_GET['occasion'])) {
            $where[] = 'FIND_IN_SET(?, occasions)';
            $params[] = sanitize($_GET['occasion']);
        }
        if (!empty($_GET['search'])) {
            $where[] = '(name LIKE ? OR description LIKE ? OR color LIKE ?)';
            $term = '%' . sanitize($_GET['search']) . '%';
            $params[] = $term; $params[] = $term; $params[] = $term;
        }
        if (!empty($_GET['min_price'])) {
            $where[] = 'price >= ?';
            $params[] = (float)$_GET['min_price'];
        }
        if (!empty($_GET['max_price'])) {
            $where[] = 'price <= ?';
            $params[] = (float)$_GET['max_price'];
        }

        // Sorting
        $sortMap = [
            'price_asc'  => 'price ASC',
            'price_desc' => 'price DESC',
            'popular'    => 'popularity DESC',
            'newest'     => 'created_at DESC',
            'name_asc'   => 'name ASC',
        ];
        $sort  = $sortMap[$_GET['sort'] ?? 'newest'] ?? 'created_at DESC';

        // Pagination
        $page  = max(1, (int)($_GET['page']  ?? 1));
        $limit = min(50, max(1, (int)($_GET['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $whereSQL = implode(' AND ', $where);

        // Count total
        $countStmt = $db->prepare("SELECT COUNT(*) as total FROM products WHERE $whereSQL");
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];

        // Fetch products
        $stmt = $db->prepare("SELECT * FROM products WHERE $whereSQL ORDER BY $sort LIMIT ? OFFSET ?");
        $stmt->execute([...$params, $limit, $offset]);
        $products = $stmt->fetchAll();

        sendSuccess([
            'products'   => $products,
            'pagination' => [
                'total'       => (int)$total,
                'page'        => $page,
                'limit'       => $limit,
                'total_pages' => ceil($total / $limit),
                'has_next'    => ($page * $limit) < $total,
                'has_prev'    => $page > 1,
            ]
        ]);
        break;

    // ── CREATE PRODUCT ────────────────────────────────────
    case 'POST':
        $auth = requireAuth();
        $body = getRequestBody();

        $v = Validator::make($body)
            ->required('name',  'Product name')
            ->minLength('name', 2, 'Product name')
            ->required('price', 'Price')
            ->numeric('price',  'Price')
            ->min('price', 0,   'Price')
            ->required('type',  'Product type');

        if ($v->fails()) sendError('Validation failed.', 422, $v->getErrors());

        $validTypes = ['clothing', 'shoes', 'jewelry', 'accessories'];
        if (!in_array($body['type'], $validTypes)) {
            sendError("Type must be one of: " . implode(', ', $validTypes), 422);
        }

        $stmt = $db->prepare("
            INSERT INTO products (name, description, price, image, type, color, occasions, style, popularity, badge)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            sanitize($body['name']),
            sanitize($body['description']  ?? ''),
            (float)$body['price'],
            sanitize($body['image']        ?? ''),
            sanitize($body['type']),
            sanitize($body['color']        ?? ''),
            sanitize($body['occasions']    ?? ''),
            sanitize($body['style']        ?? ''),
            (int)($body['popularity']      ?? 80),
            sanitize($body['badge']        ?? ''),
        ]);

        $newId = $db->lastInsertId();
        $stmt  = $db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$newId]);

        sendSuccess($stmt->fetch(), 'Product created successfully.', 201);
        break;

    // ── UPDATE PRODUCT ────────────────────────────────────
    case 'PUT':
        $auth = requireAuth();
        if (!$id) sendError('Product ID required.', 400);

        $stmt = $db->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) sendError('Product not found.', 404);

        $body = getRequestBody();
        $v = Validator::make($body)
            ->required('name',  'Product name')
            ->required('price', 'Price')
            ->numeric('price',  'Price')
            ->min('price', 0,   'Price');

        if ($v->fails()) sendError('Validation failed.', 422, $v->getErrors());

        $stmt = $db->prepare("
            UPDATE products
            SET name=?, description=?, price=?, image=?, type=?, color=?, occasions=?, style=?, popularity=?, badge=?
            WHERE id=?
        ");
        $stmt->execute([
            sanitize($body['name']),
            sanitize($body['description']  ?? ''),
            (float)$body['price'],
            sanitize($body['image']        ?? ''),
            sanitize($body['type']         ?? ''),
            sanitize($body['color']        ?? ''),
            sanitize($body['occasions']    ?? ''),
            sanitize($body['style']        ?? ''),
            (int)($body['popularity']      ?? 80),
            sanitize($body['badge']        ?? ''),
            $id,
        ]);

        $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        sendSuccess($stmt->fetch(), 'Product updated successfully.');
        break;

    // ── DELETE PRODUCT ────────────────────────────────────
    case 'DELETE':
        $auth = requireAuth();
        if (!$id) sendError('Product ID required.', 400);

        $stmt = $db->prepare("SELECT id, name FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if (!$product) sendError('Product not found.', 404);

        $db->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
        sendSuccess(['deleted_id' => $id], "Product '{$product['name']}' deleted.");
        break;

    default:
        sendError('Method not allowed.', 405);
}
