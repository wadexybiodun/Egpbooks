<?php
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'egpbooks');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

define('BASE_URL', 'http://localhost/egpbooks');
define('SITE_NAME', 'EGPBooks');
define('SITE_TAGLINE', 'Egypt\'s Premier Online Bookstore');

define('SMTP_HOST', getenv('SMTP_HOST') ?: 'localhost');
define('SMTP_PORT', getenv('SMTP_PORT') ?: '587');
define('SMTP_USER', getenv('SMTP_USER') ?: 'officialegpbooks@gmail.com');
define('SMTP_PASS', getenv('SMTP_PASS') ?: 'dxovyzmyvjnevjrc');
define('SMTP_ENCRYPTION', getenv('SMTP_ENCRYPTION') ?: 'tls');
define('SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL') ?: 'noreply@egpbooks.com');
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: 'EGPBooks');

define('PAYSTACK_PUBLIC_KEY', getenv('PAYSTACK_PUBLIC_KEY') ?: 'pk_test_978aff721b3f79731f666e3ea1765164e1967e6b');
define('PAYSTACK_SECRET_KEY', getenv('PAYSTACK_SECRET_KEY') ?: 'sk_test_a36e5d9d4deec6de5ad41eafeaa6ad7cc5927903');

date_default_timezone_set('Africa/Cairo');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            error_log('EGPBooks DB Error: ' . $e->getMessage());
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    return $pdo;
}

function getDBStatus() {
    $result = [
        'host' => DB_HOST,
        'port' => DB_PORT,
        'database' => DB_NAME,
        'user' => DB_USER,
        'connected' => false,
        'message' => '',
    ];
    try {
        $db = getDB();
        $stmt = $db->query("SELECT VERSION() as version");
        $version = $stmt->fetch();
        $result['connected'] = true;
        $result['message'] = 'Database connected successfully';
        $result['server_version'] = $version['version'] ?? 'unknown';
        $result['connection_info'] = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME;
    } catch (Exception $e) {
        $result['message'] = $e->getMessage();
    }
    return $result;
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isPublisher() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'publisher';
}

function isAffiliate() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'affiliate';
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

function generateSlug($string) {
    $string = mb_strtolower($string, 'UTF-8');
    $string = preg_replace('/[^\p{L}\p{N}\s-]/u', '', $string);
    $string = preg_replace('/[\s-]+/', '-', $string);
    $string = trim($string, '-');
    return $string;
}

function generateOrderNumber() {
    return 'NGN-' . strtoupper(bin2hex(random_bytes(4)));
}

function timeAgo($timestamp) {
    $diff = time() - strtotime($timestamp);
    $units = [
        31536000 => 'year',
        2592000 => 'month',
        604800 => 'week',
        86400 => 'day',
        3600 => 'hour',
        60 => 'minute',
        1 => 'second'
    ];
    foreach ($units as $seconds => $unit) {
        $count = floor($diff / $seconds);
        if ($count >= 1) {
            return $count . ' ' . $unit . ($count > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}
?>