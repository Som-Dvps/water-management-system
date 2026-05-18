<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function app_url(string $path = ''): string
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    if (str_contains($base, '/admin') || str_contains($base, '/staff') || str_contains($base, '/auth') || str_contains($base, '/reports') || str_contains($base, '/ajax')) {
        $base = dirname($base);
    }
    return ($base === '/' ? '' : $base) . '/' . ltrim($path, '/');
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(419);
            exit('Invalid CSRF token.');
        }
    }
}

function redirect(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

function setting(string $key, string $default = ''): string
{
    $stmt = db()->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    return (string)($stmt->fetchColumn() ?: $default);
}

function active_tariff(): array
{
    $stmt = db()->query("SELECT * FROM water_tariffs WHERE status='active' ORDER BY effective_date DESC, id DESC LIMIT 1");
    return $stmt->fetch() ?: ['id' => 0, 'price_per_unit' => 0];
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_html(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show" role="alert">' . e($flash['message']) . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function next_code(string $prefix, string $table, string $column): string
{
    $stmt = db()->query("SELECT COUNT(*) FROM {$table}");
    return sprintf('%s-%04d', $prefix, ((int)$stmt->fetchColumn()) + 1);
}

function notify(string $title, string $message, string $type = 'info', string $target = 'all'): void
{
    $stmt = db()->prepare('INSERT INTO notifications (title, message, type, role_target) VALUES (?, ?, ?, ?)');
    $stmt->execute([$title, $message, $type, $target]);
}

function update_bill_status(int $billId): void
{
    $stmt = db()->prepare('SELECT amount, amount_paid, due_date FROM bills WHERE id = ?');
    $stmt->execute([$billId]);
    $bill = $stmt->fetch();
    if (!$bill) {
        return;
    }
    $status = 'unpaid';
    if ((float)$bill['amount_paid'] >= (float)$bill['amount']) {
        $status = 'paid';
    } elseif ((float)$bill['amount_paid'] > 0) {
        $status = 'partial';
    } elseif (strtotime($bill['due_date']) < strtotime(date('Y-m-d'))) {
        $status = 'overdue';
    }
    $update = db()->prepare('UPDATE bills SET status = ? WHERE id = ?');
    $update->execute([$status, $billId]);
}

function dashboard_stats(): array
{
    $pdo = db();
    return [
        'customers' => (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
        'staff' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='staff'")->fetchColumn(),
        'bills' => (int)$pdo->query('SELECT COUNT(*) FROM bills')->fetchColumn(),
        'payments' => (float)$pdo->query('SELECT COALESCE(SUM(amount_paid),0) FROM payments')->fetchColumn(),
        'unpaid' => (int)$pdo->query("SELECT COUNT(*) FROM bills WHERE status IN ('unpaid','partial','overdue')")->fetchColumn(),
        'monthly_income' => (float)$pdo->query('SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE MONTH(payment_date)=MONTH(CURDATE()) AND YEAR(payment_date)=YEAR(CURDATE())')->fetchColumn(),
        'usage' => (float)$pdo->query('SELECT COALESCE(SUM(units_used),0) FROM meter_readings WHERE MONTH(reading_date)=MONTH(CURDATE()) AND YEAR(reading_date)=YEAR(CURDATE())')->fetchColumn(),
    ];
}

function upload_photo(string $field): ?string
{
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $type = mime_content_type($_FILES[$field]['tmp_name']);
    if (!isset($allowed[$type])) {
        return null;
    }
    $name = uniqid('photo_', true) . '.' . $allowed[$type];
    $target = __DIR__ . '/../uploads/' . $name;
    move_uploaded_file($_FILES[$field]['tmp_name'], $target);
    return 'uploads/' . $name;
}

