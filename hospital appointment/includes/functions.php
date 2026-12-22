<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!ob_get_level()) {
    ob_start();
}

// Base URL (supports hosting in a subfolder like /hospital-appointment)
$__docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
$__appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$__base = '';
if ($__docRoot && $__appRoot && strpos($__appRoot, $__docRoot) === 0) {
    $__base = rtrim(substr($__appRoot, strlen($__docRoot)), '/');
}
if (!defined('BASE_URL')) define('BASE_URL', $__base);

function url(string $path = ''): string {
    $path = '/' . ltrim($path, '/');
    $base = defined('BASE_URL') ? BASE_URL : '';
    return $base . $path;
}


function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never {
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        header('Location: ' . $path);
        exit;
    }
    $base = defined('BASE_URL') ? BASE_URL : '';
    // Avoid double-prefixing
    if ($base !== '' && strpos($path, $base . '/') === 0) {
        header('Location: ' . $path);
        exit;
    }
    // normalize accidental double base
    if ($base !== '' && strpos($path, $base . $base . '/') === 0) {
        $path = substr($path, strlen($base));
    }
    if (strpos($path, '/') === 0) {
        $path = $base . $path;
    }
    header('Location: ' . $path);
    exit;
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(string $role = null): void {
    if (!is_logged_in()) {
        set_flash('error', 'Please log in to continue.');
        $next = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('/login.php?redirect=' . urlencode($next));
    }
    if ($role !== null && ($_SESSION['user']['role'] ?? '') !== $role) {
        set_flash('error', 'You do not have permission to access that page.');
        redirect('/login.php');
    }
}

function generate_appointment_id(): string {
    return 'APT-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
}

function sanitize(string $value): string {
    return trim($value);
}

function is_valid_date(string $date): bool {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function is_valid_time(string $time): bool {
    $t = DateTime::createFromFormat('H:i', $time);
    if ($t && $t->format('H:i') === $time) return true;
    $t = DateTime::createFromFormat('H:i:s', $time);
    return $t && $t->format('H:i:s') === $time;
}

function fmt_time(string $time): string {
    $t = DateTime::createFromFormat('H:i:s', $time);
    if (!$t) $t = DateTime::createFromFormat('H:i', $time);
    return $t ? $t->format('g:i A') : $time;
}

function fmt_date(string $date): string {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d ? $d->format('M j, Y') : $date;
}

function day_name(string $date): string {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d ? $d->format('l') : '';
}

function old(string $key, string $default = ''): string {
    return e($_SESSION['old'][$key] ?? $default);
}

function set_old(array $data): void {
    $_SESSION['old'] = $data;
}

function clear_old(): void {
    unset($_SESSION['old']);
}

function status_badge(string $status): string {
    $map = [
        'Pending' => 'badge-pending',
        'Confirmed' => 'badge-confirmed',
        'Completed' => 'badge-completed',
        'Cancelled' => 'badge-cancelled',
    ];
    $class = $map[$status] ?? 'badge-pending';
    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}
