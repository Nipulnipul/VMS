<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

if (isset($_GET['page'])) {
    $page = (string) $_GET['page'];
} elseif (currentUser()) {
    $page = 'dashboard';
} else {
    $page = 'login';
}

// Clear the signed-in session when the logout route is requested.
if ($page === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php?page=login');
    exit;
}

// The first administrator is created through a one-time setup form.
// Handle the first administrator setup page and its form submission.
if ($page === 'setup') {
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount > 0) {
        http_response_code(403);
        exit('Initial setup is already complete.');
    }
    // Save the administrator only when the setup form is submitted.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyCsrf();
        $fullName = postString('full_name', 120);
        $username = postString('username', 60);
        $password = (string) ($_POST['password'] ?? '');
        if ($fullName === '' || $username === '' || strlen($password) < 10) {
            flash('Enter your name, a username, and a password of at least 10 characters.', 'error');
            redirect('setup');
        }
        $statement = $pdo->prepare(
            'INSERT INTO users (full_name, username, password_hash, role)
             VALUES (:full_name, :username, :password_hash, \'administrator\')'
        );
        try {
            $statement->execute([
                'full_name' => $fullName,
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $exception) {
            flash('That username is already in use. Choose another one.', 'error');
            redirect('setup');
        }
        flash('Administrator created. You can now sign in.');
        redirect('login');
    }
    $title = 'Initial setup';
    require __DIR__ . '/views/header_guest.php';
    require __DIR__ . '/views/setup.php';
    require __DIR__ . '/views/footer_guest.php';
    exit;
}

// Check submitted credentials and create a session for an active account.
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $statement = $pdo->prepare(
        'SELECT id, full_name, username, password_hash, role, assistant_id
         FROM users WHERE username = :username AND is_active = 1 LIMIT 1'
    );
    $statement->execute(['username' => postString('username', 60)]);
    $user = $statement->fetch();

    if ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
        session_regenerate_id(true);
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        audit($pdo, (int) $user['id'], 'sign_in', 'user', (int) $user['id']);
        redirect('dashboard');
    }

    flash('The username or password was not recognized.', 'error');
    redirect('login');
}

// Show the sign-in form for a normal GET request.
if ($page === 'login') {
    $title = 'Sign in';
    require __DIR__ . '/views/header_guest.php';
    require __DIR__ . '/views/login.php';
    require __DIR__ . '/views/footer_guest.php';
    exit;
}

// Validate and save a transport request submitted by an allowed user.
if ($page === 'new-request' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['requesting_user', 'administrator']);
    verifyCsrf();

    $start = postString('travel_start', 30);
    $return = postString('expected_return', 30);
    $passengers = filter_var($_POST['passenger_count'] ?? null, FILTER_VALIDATE_INT);

    $pickup = postString('pickup_location', 180);
    $destination = postString('destination', 180);
    $purpose = postString('purpose', 2000);
    if (!isValidLocalDateTime($start) || !isValidLocalDateTime($return)
        || strtotime($return) <= strtotime($start)
        || $pickup === '' || $destination === '' || $purpose === ''
        || !$passengers || $passengers < 1 || $passengers > 100) {
        flash('Enter a valid travel period and passenger count.', 'error');
        redirect('new-request');
    }

    $statement = $pdo->prepare(
        'INSERT INTO bookings
            (requester_id, travel_start, expected_return, pickup_location, destination,
             purpose, passenger_count, passenger_information)
         VALUES (:requester_id, :travel_start, :expected_return, :pickup, :destination,
                 :purpose, :passenger_count, :passenger_information)'
    );
    $statement->execute([
        'requester_id' => currentUser()['id'],
        'travel_start' => date('Y-m-d H:i:s', strtotime($start)),
        'expected_return' => date('Y-m-d H:i:s', strtotime($return)),
        'pickup' => $pickup,
        'destination' => $destination,
        'purpose' => $purpose,
        'passenger_count' => $passengers,
        'passenger_information' => postString('passenger_information', 500),
    ]);
    $bookingId = (int) $pdo->lastInsertId();
    audit($pdo, (int) currentUser()['id'], 'request_submitted', 'booking', $bookingId);
    flash('Your transport request has been submitted.');
    redirect('requests');
}

require_once dirname(__DIR__) . '/app/actions/catalog.php';
require_once dirname(__DIR__) . '/app/actions/booking.php';
require_once dirname(__DIR__) . '/app/actions/trips.php';
require_once dirname(__DIR__) . '/app/actions/maintenance.php';

requireLogin();
$title = pageTitle($page);
require __DIR__ . '/views/header.php';

switch ($page) {
    case 'dashboard':
        require __DIR__ . '/views/dashboard.php';
        break;
    case 'requests':
        require __DIR__ . '/views/requests.php';
        break;
    case 'assign':
        requireRole(['administrator', 'transport_officer']);
        require __DIR__ . '/views/assign.php';
        break;
    case 'assignments':
        requireRole(['administrator', 'transport_officer', 'transport_assistant']);
        require __DIR__ . '/views/assignments.php';
        break;
    case 'trips':
        requireRole(['administrator', 'transport_officer', 'transport_assistant']);
        require __DIR__ . '/views/trips.php';
        break;
    case 'users':
        requireRole(['administrator']);
        require __DIR__ . '/views/users.php';
        break;
    case 'new-request':
        requireRole(['requesting_user', 'administrator']);
        require __DIR__ . '/views/new_request.php';
        break;
    case 'vehicles':
        requireRole(['administrator', 'transport_officer']);
        require __DIR__ . '/views/vehicles.php';
        break;
    case 'assistants':
        requireRole(['administrator', 'transport_officer']);
        require __DIR__ . '/views/assistants.php';
        break;
    case 'maintenance':
        requireRole(['administrator', 'transport_officer']);
        require __DIR__ . '/views/maintenance.php';
        break;
    case 'reports':
        requireRole(['administrator', 'transport_officer']);
        require __DIR__ . '/views/reports.php';
        break;
    case 'audit-logs':
        requireRole(['administrator']);
        require __DIR__ . '/views/audit_logs.php';
        break;
    case 'settings':
        require __DIR__ . '/views/settings.php';
        break;
    default:
        http_response_code(404);
        echo '<section class="panel"><h1>Page not found</h1><p>Choose a page from the navigation.</p></section>';
}

require __DIR__ . '/views/footer.php';
