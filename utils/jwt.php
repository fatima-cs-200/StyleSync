<?php
// ============================================================
// STYLESYNC — JWT UTILITY
// File: utils/jwt.php
// ============================================================

class JWT {

    // Generate a JWT token
    public static function generate(array $payload): string {
        $header = self::base64url_encode(json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256'
        ]));

        $payload['iat'] = time();
        $payload['exp'] = time() + JWT_EXPIRE;

        $payloadEncoded = self::base64url_encode(json_encode($payload));

        $signature = self::base64url_encode(
            hash_hmac('sha256', "$header.$payloadEncoded", JWT_SECRET, true)
        );

        return "$header.$payloadEncoded.$signature";
    }

    // Verify and decode a JWT token
    public static function verify(string $token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return false;

        [$header, $payload, $signature] = $parts;

        $expectedSig = self::base64url_encode(
            hash_hmac('sha256', "$header.$payload", JWT_SECRET, true)
        );

        if (!hash_equals($expectedSig, $signature)) return false;

        $data = json_decode(self::base64url_decode($payload), true);
        if (!$data) return false;

        if (isset($data['exp']) && $data['exp'] < time()) return false;

        return $data;
    }

    private static function base64url_encode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64url_decode(string $data): string {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}

// ── HELPER FUNCTIONS ──────────────────────────────────────

function getToken(): string {
    // Method 1: Standard Authorization header
    $auth = '';

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $auth = $value;
                break;
            }
        }
    }

    // Method 2: $_SERVER fallback (for XAMPP/Apache)
    if (empty($auth)) {
        if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
    }

    // Extract Bearer token
    if (preg_match('/Bearer\s+(.*)$/i', $auth, $matches)) {
        return $matches[1];
    }

    return '';
}

function requireAuth(): array {
    $token = getToken();

    if (empty($token)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required. Please login.']);
        exit();
    }

    $data = JWT::verify($token);

    if (!$data) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired token. Please login again.']);
        exit();
    }

    return $data;
}