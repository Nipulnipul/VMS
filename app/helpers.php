<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $page = 'dashboard'): never
{
    header('Location: index.php?page=' . urlencode($page));
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function audit(PDO $pdo, ?int $userId, string $action, string $type, ?int $recordId, ?string $details = null): void
{
    $statement = $pdo->prepare(
        'INSERT INTO audit_logs (user_id, action, record_type, record_id, details)
         VALUES (:user_id, :action, :record_type, :record_id, :details)'
    );
    $statement->execute([
        'user_id' => $userId,
        'action' => $action,
        'record_type' => $type,
        'record_id' => $recordId,
        'details' => $details,
    ]);
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void
{
    $sentToken = $_POST['csrf_token'] ?? '';
    $savedToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sentToken) || !hash_equals($savedToken, $sentToken)) {
        http_response_code(419);
        exit('This form has expired. Go back, refresh the page, and try again.');
    }
}

function postString(string $key, int $maxLength = 500): string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    return mb_substr($value, 0, $maxLength);
}

function pageTitle(string $page): string
{
    switch ($page) {
        case 'dashboard':
            return 'Dashboard';
        case 'requests':
            return 'Transport requests';
        case 'new-request':
            return 'New transport request';
        case 'assign':
            return 'Assign a request';
        case 'assignments':
            return 'Vehicle assignments';
        case 'trips':
            return 'Trips and mileage';
        case 'users':
            return 'User accounts';
        case 'vehicles':
            return 'Vehicles';
        case 'assistants':
            return 'Transport Assistants';
        case 'maintenance':
            return 'Maintenance';
        case 'reports':
            return 'Reports';
        case 'audit-logs':
            return 'Audit logs';
        case 'settings':
            return 'Account settings';
        default:
            return 'Vehicle Transport Management';
    }
}

function formatDateTime(?string $value): string
{
    if (!$value) {
        return '—';
    }
    return date('d M Y, H:i', strtotime($value));
}

function isValidDate(string $value): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts)) {
        return false;
    }
    return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
}

function isValidLocalDateTime(string $value): bool
{
    $parsedDate = DateTime::createFromFormat('!Y-m-d\TH:i', $value);
    $errors = DateTime::getLastErrors();
    if ($parsedDate === false || $parsedDate->format('Y-m-d\TH:i') !== $value) {
        return false;
    }

    if ($errors === false) {
        return true;
    }

    return $errors['warning_count'] === 0 && $errors['error_count'] === 0;
}

/** Return a small, consistent inline SVG icon without loading external assets. */
function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'dashboard' => '<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>',
        'booking' => '<path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'vehicle' => '<path d="M5 17h14l1-6-2-5H6l-2 5 1 6Z"/><path d="M4 11h16M7 17v2m10-2v2M7 14h.01M17 14h.01"/>',
        'people' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'maintenance' => '<path d="M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 0 0 6.4-6.4L14 13l-3-3 3.7-3.7Z"/>',
        'report' => '<path d="M4 19V5m0 14h17"/><path d="m7 15 4-4 3 2 5-6"/>',
        'trip' => '<path d="M4 12h15m-6-6 6 6-6 6"/><circle cx="5" cy="6" r="2"/><circle cx="5" cy="18" r="2"/>',
        'audit' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/><path d="M5 3H3v18h2"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.6a8 8 0 0 1-1.7 1l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.7-1l-1.7.6-1.4-2.4 1.4-1.1a7 7 0 0 1 0-2l-1.4-1.1 1.4-2.4 1.7.6a8 8 0 0 1 1.7-1l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.7 1l1.7-.6 1.4 2.4-1.4 1.1a7 7 0 0 1 0 2Z"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close' => '<path d="m18 6-12 12M6 6l12 12"/>',
        'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
    ];
    $path = $paths[$name] ?? $paths['dashboard'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $path . '</svg>';
}
