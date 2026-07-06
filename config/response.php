<?php
// ============================================================
// STYLESYNC — RESPONSE & CORS HELPERS
// File: config/response.php
// ============================================================

// ── CORS Headers ─────────────────────────────────────────
function setCORSHeaders(): void {
    header("Access-Control-Allow-Origin: *");  // In production: replace * with your frontend URL
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
    header("Content-Type: application/json; charset=UTF-8");

    // Handle preflight OPTIONS request
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
}

// ── Success Response ─────────────────────────────────────
function sendSuccess(mixed $data = null, string $message = 'Success', int $code = 200): void {
    http_response_code($code);
    $response = ['success' => true, 'message' => $message];
    if ($data !== null) $response['data'] = $data;
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

// ── Error Response ────────────────────────────────────────
function sendError(string $message, int $code = 400, array $errors = []): void {
    http_response_code($code);
    $response = ['success' => false, 'message' => $message];
    if (!empty($errors)) $response['errors'] = $errors;
    echo json_encode($response, JSON_PRETTY_PRINT);
    exit();
}

// ── Get JSON Body ─────────────────────────────────────────
function getRequestBody(): array {
    $body = file_get_contents("php://input");
    $data = json_decode($body, true);
    return is_array($data) ? $data : [];
}

// ── Sanitize Input ────────────────────────────────────────
function sanitize(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)));
}

// ── Validate Email ────────────────────────────────────────
function isValidEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// ── Get Request Method ───────────────────────────────────
function getMethod(): string {
    return $_SERVER['REQUEST_METHOD'];
}
