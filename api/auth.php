<?php
// ============================================================
// STYLESYNC — AUTH API
// File: api/auth.php
//
// Routes:
//   POST /api/auth.php?action=register  → Register new user
//   POST /api/auth.php?action=login     → Login user
//   GET  /api/auth.php?action=profile   → Get logged-in user profile (protected)
//   PUT  /api/auth.php?action=profile   → Update profile (protected)
// ============================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/response.php';
require_once __DIR__ . '/../utils/jwt.php';
require_once __DIR__ . '/../utils/validator.php';

setCORSHeaders();

$db     = Database::getInstance()->getConnection();
$action = $_GET['action'] ?? '';
$method = getMethod();

switch ($action) {

    // ── REGISTER ─────────────────────────────────────────
    case 'register':
        if ($method !== 'POST') sendError('Method not allowed.', 405);

        $body = getRequestBody();

        $v = Validator::make($body)
            ->required('name',     'Name')
            ->minLength('name', 2, 'Name')
            ->maxLength('name', 100, 'Name')
            ->required('email',    'Email')
            ->email('email')
            ->required('password', 'Password')
            ->minLength('password', 6, 'Password');

        if ($v->fails()) sendError('Validation failed.', 422, $v->getErrors());

        $name     = sanitize($body['name']);
        $email    = strtolower(trim($body['email']));
        $password = $body['password'];

        // Check if email already exists
        $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            sendError('An account with this email already exists.', 409);
        }

        // Hash password using bcrypt
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $stmt = $db->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$name, $email, $hashedPassword]);
        $userId = $db->lastInsertId();

        // Generate token
        $token = JWT::generate(['user_id' => $userId, 'email' => $email, 'name' => $name]);

        sendSuccess([
            'token' => $token,
            'user'  => ['id' => $userId, 'name' => $name, 'email' => $email]
        ], 'Account created successfully.', 201);
        break;

    // ── LOGIN ─────────────────────────────────────────────
    case 'login':
        if ($method !== 'POST') sendError('Method not allowed.', 405);

        $body = getRequestBody();

        $v = Validator::make($body)
            ->required('email',    'Email')
            ->email('email')
            ->required('password', 'Password');

        if ($v->fails()) sendError('Validation failed.', 422, $v->getErrors());

        $email    = strtolower(trim($body['email']));
        $password = $body['password'];

        $stmt = $db->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            sendError('Invalid email or password.', 401);
        }

        // Generate token
        $token = JWT::generate([
            'user_id' => $user['id'],
            'email'   => $user['email'],
            'name'    => $user['name']
        ]);

        sendSuccess([
            'token' => $token,
            'user'  => [
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email']
            ]
        ], 'Login successful.');
        break;

    // ── GET PROFILE (Protected) ───────────────────────────
    case 'profile':
        $auth = requireAuth();

        if ($method === 'GET') {
            $stmt = $db->prepare("SELECT id, name, email, created_at FROM users WHERE id = ?");
            $stmt->execute([$auth['user_id']]);
            $user = $stmt->fetch();

            if (!$user) sendError('User not found.', 404);
            sendSuccess($user, 'Profile retrieved.');
        }

        // ── UPDATE PROFILE ───────────────────────────────
        if ($method === 'PUT') {
            $body = getRequestBody();

            $v = Validator::make($body)
                ->required('name', 'Name')
                ->minLength('name', 2, 'Name');

            if ($v->fails()) sendError('Validation failed.', 422, $v->getErrors());

            $name = sanitize($body['name']);

            // Optional password update
            if (!empty($body['new_password'])) {
                if (strlen($body['new_password']) < 6) {
                    sendError('New password must be at least 6 characters.', 422);
                }
                // Verify current password first
                if (empty($body['current_password'])) {
                    sendError('Current password required to set new password.', 422);
                }
                $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$auth['user_id']]);
                $row = $stmt->fetch();
                if (!password_verify($body['current_password'], $row['password'])) {
                    sendError('Current password is incorrect.', 401);
                }
                $newHash = password_hash($body['new_password'], PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $db->prepare("UPDATE users SET name = ?, password = ? WHERE id = ?");
                $stmt->execute([$name, $newHash, $auth['user_id']]);
            } else {
                $stmt = $db->prepare("UPDATE users SET name = ? WHERE id = ?");
                $stmt->execute([$name, $auth['user_id']]);
            }

            sendSuccess(['name' => $name], 'Profile updated successfully.');
        }
        break;

    default:
        sendError('Invalid action. Available: register, login, profile', 404);
}
