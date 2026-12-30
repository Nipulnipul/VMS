<?php
declare(strict_types=1);

// Handle vehicle creation and status changes from the vehicles page.
if ($page === 'vehicles' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['administrator', 'transport_officer']);
    verifyCsrf();
    $action = postString('action', 30);

    // Apply the requested status change instead of creating a new vehicle.
    if ($action === 'update_status') {
        $vehicleId = filter_var($_POST['vehicle_id'] ?? null, FILTER_VALIDATE_INT);
        $status = postString('status', 20);
        if (!$vehicleId || !in_array($status, ['available', 'unavailable', 'maintenance', 'retired'], true)) {
            flash('Choose a valid vehicle status.', 'error');
            redirect('vehicles');
        }
        $pdo->prepare('UPDATE vehicles SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $vehicleId]);
        audit($pdo, (int) currentUser()['id'], 'vehicle_status_changed', 'vehicle', $vehicleId, $status);
        flash('Vehicle status updated.');
        redirect('vehicles');
    }

    $registration = strtoupper(postString('registration_number', 30));
    $vehicleType = postString('vehicle_type', 80);
    $model = postString('model', 100);
    $mileage = filter_var($_POST['current_mileage'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($registration === '' || $vehicleType === '' || $mileage === false || $mileage < 0) {
        flash('Enter a registration number, vehicle type, and valid mileage.', 'error');
        redirect('vehicles');
    }
    $modelValue = null;
    if ($model) {
        $modelValue = $model;
    }
    try {
        $statement = $pdo->prepare(
            'INSERT INTO vehicles (registration_number, vehicle_type, model, current_mileage)
             VALUES (:registration, :vehicle_type, :model, :mileage)'
        );
        $statement->execute([
            'registration' => $registration,
            'vehicle_type' => $vehicleType,
            'model' => $modelValue,
            'mileage' => $mileage,
        ]);
        $vehicleId = (int) $pdo->lastInsertId();
        audit($pdo, (int) currentUser()['id'], 'vehicle_created', 'vehicle', $vehicleId);
        flash('Vehicle added.');
    } catch (PDOException $exception) {
        flash('That registration number already exists.', 'error');
    }
    redirect('vehicles');
}

// Handle transport assistant creation and status changes from its page.
if ($page === 'assistants' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['administrator', 'transport_officer']);
    verifyCsrf();
    $action = postString('action', 30);

    // Apply the requested status change instead of creating a new assistant.
    if ($action === 'update_status') {
        $assistantId = filter_var($_POST['assistant_id'] ?? null, FILTER_VALIDATE_INT);
        $status = postString('status', 20);
        if (!$assistantId || !in_array($status, ['available', 'unavailable', 'inactive'], true)) {
            flash('Choose a valid assistant status.', 'error');
            redirect('assistants');
        }
        $pdo->prepare('UPDATE transport_assistants SET status = :status WHERE id = :id')
            ->execute(['status' => $status, 'id' => $assistantId]);
        audit($pdo, (int) currentUser()['id'], 'assistant_status_changed', 'transport_assistant', $assistantId, $status);
        flash('Transport Assistant status updated.');
        redirect('assistants');
    }

    $name = postString('full_name', 120);
    $serviceNumber = postString('service_number', 40);
    $contactNumber = postString('contact_number', 40);
    if ($name === '' || $serviceNumber === '') {
        flash('Enter the assistant name and service number.', 'error');
        redirect('assistants');
    }
    $contactNumberValue = null;
    if ($contactNumber) {
        $contactNumberValue = $contactNumber;
    }
    try {
        $statement = $pdo->prepare(
            'INSERT INTO transport_assistants (full_name, service_number, contact_number)
             VALUES (:name, :service_number, :contact_number)'
        );
        $statement->execute([
            'name' => $name,
            'service_number' => $serviceNumber,
            'contact_number' => $contactNumberValue,
        ]);
        $assistantId = (int) $pdo->lastInsertId();
        audit($pdo, (int) currentUser()['id'], 'assistant_created', 'transport_assistant', $assistantId);
        flash('Transport Assistant added.');
    } catch (PDOException $exception) {
        flash('That service number already exists.', 'error');
    }
    redirect('assistants');
}

// Handle administrator account creation and account status changes.
if ($page === 'users' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['administrator']);
    verifyCsrf();
    // Change an existing account's active flag when that action was submitted.
    if (postString('action', 30) === 'set_active') {
        $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $isActive = filter_var($_POST['is_active'] ?? null, FILTER_VALIDATE_INT);
        if (!$userId || !in_array($isActive, [0, 1], true) || $userId === (int) currentUser()['id']) {
            flash('You cannot change your own account status.', 'error');
            redirect('users');
        }
        $pdo->prepare('UPDATE users SET is_active = :is_active WHERE id = :id')
            ->execute(['is_active' => $isActive, 'id' => $userId]);
        if ($isActive === 1) {
            $statusLabel = 'active';
        } else {
            $statusLabel = 'inactive';
        }
        audit($pdo, (int) currentUser()['id'], 'user_status_changed', 'user', $userId, $statusLabel);
        flash('User account status updated.');
        redirect('users');
    }
    $name = postString('full_name', 120);
    $username = postString('username', 60);
    $password = (string) ($_POST['password'] ?? '');
    $role = postString('role', 40);
    $validRoles = ['transport_officer', 'requesting_user', 'transport_assistant'];
    $assistantId = filter_var($_POST['assistant_id'] ?? '', FILTER_VALIDATE_INT);
    if ($name === '' || $username === '' || strlen($password) < 10 || !in_array($role, $validRoles, true)) {
        flash('Complete all required fields and use a password of at least 10 characters.', 'error');
        redirect('users');
    }
    if ($role === 'transport_assistant' && !$assistantId) {
        flash('Link the account to a Transport Assistant record.', 'error');
        redirect('users');
    }
    $linkedAssistantId = null;
    if ($role === 'transport_assistant') {
        $linkedAssistantId = $assistantId;
    }
    try {
        $statement = $pdo->prepare(
            'INSERT INTO users (full_name, username, password_hash, role, assistant_id)
             VALUES (:name, :username, :password_hash, :role, :assistant_id)'
        );
        $statement->execute([
            'name' => $name,
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'assistant_id' => $linkedAssistantId,
        ]);
        $newUserId = (int) $pdo->lastInsertId();
        audit($pdo, (int) currentUser()['id'], 'user_created', 'user', $newUserId, $role);
        flash('User account created.');
    } catch (PDOException $exception) {
        flash('That username may already exist, or the assistant account is already linked.', 'error');
    }
    redirect('users');
}
