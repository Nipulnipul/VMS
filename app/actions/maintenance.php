<?php
declare(strict_types=1);

// Validate and save a maintenance record submitted from its page.
if ($page === 'maintenance' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['administrator', 'transport_officer']);
    verifyCsrf();
    $vehicleId = filter_var($_POST['vehicle_id'] ?? null, FILTER_VALIDATE_INT);
    $mileage = filter_var($_POST['mileage'] ?? null, FILTER_VALIDATE_FLOAT);
    $type = postString('maintenance_type', 100);
    $date = postString('maintenance_date', 20);
    if (!$vehicleId || $mileage === false || $mileage < 0 || $type === '' || !isValidDate($date)) {
        flash('Complete the required maintenance fields with valid values.', 'error');
        redirect('maintenance');
    }
    $statement = $pdo->prepare(
        'INSERT INTO maintenance_records
            (vehicle_id, recorded_by, maintenance_date, maintenance_type, mileage,
             description, next_due_date, next_due_mileage)
         VALUES (:vehicle_id, :recorded_by, :maintenance_date, :type, :mileage,
                 :description, :next_due_date, :next_due_mileage)'
    );
    $nextDueDate = postString('next_due_date', 20);
    if ($nextDueDate !== '' && !isValidDate($nextDueDate)) {
        flash('Enter a valid next maintenance due date.', 'error');
        redirect('maintenance');
    }
    $nextDueMileageInput = $_POST['next_due_mileage'] ?? '';
    if ($nextDueMileageInput === '') {
        $nextDueMileage = null;
    } else {
        $nextDueMileage = filter_var($nextDueMileageInput, FILTER_VALIDATE_FLOAT);
    }
    if ($nextDueMileage === false || ($nextDueMileage !== null && $nextDueMileage < 0)) {
        flash('Enter a valid next maintenance mileage.', 'error');
        redirect('maintenance');
    }
    $description = postString('description', 2000);
    if (!$description) {
        $description = null;
    }
    if ($nextDueDate === '') {
        $nextDueDate = null;
    }

    $statement->execute([
        'vehicle_id' => $vehicleId,
        'recorded_by' => currentUser()['id'],
        'maintenance_date' => $date,
        'type' => $type,
        'mileage' => $mileage,
        'description' => $description,
        'next_due_date' => $nextDueDate,
        'next_due_mileage' => $nextDueMileage,
    ]);
    $maintenanceId = (int) $pdo->lastInsertId();
    audit($pdo, (int) currentUser()['id'], 'maintenance_recorded', 'maintenance', $maintenanceId);
    flash('Maintenance record saved.');
    redirect('maintenance');
}
