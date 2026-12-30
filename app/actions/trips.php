<?php
declare(strict_types=1);

// Start or complete an assigned trip from the trips form.
if ($page === 'trips' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['administrator', 'transport_officer', 'transport_assistant']);
    verifyCsrf();
    $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
    $action = postString('trip_action', 20);
    $tripQuery = $pdo->prepare(
        'SELECT b.status, b.id, a.assistant_id, v.id AS vehicle_id, v.current_mileage
         FROM bookings b JOIN assignments a ON a.booking_id = b.id
         JOIN vehicles v ON v.id = a.vehicle_id WHERE b.id = :id'
    );
    $tripQuery->execute(['id' => $bookingId]);
    $tripBooking = $tripQuery->fetch();
    $userIsAssignedAssistant = false;
    if ($tripBooking && currentUser()['role'] === 'transport_assistant') {
        $userIsAssignedAssistant =
            (int) $tripBooking['assistant_id'] === (int) currentUser()['assistant_id'];
    }
    if (!$tripBooking || (currentUser()['role'] === 'transport_assistant' && !$userIsAssignedAssistant)) {
        flash('Trip not found or you are not assigned to it.', 'error');
        redirect('trips');
    }

    // Record departure details only for a trip that is ready to start.
    if ($action === 'start' && $tripBooking['status'] === 'assigned') {
        $startingMileage = filter_var($_POST['starting_mileage'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($startingMileage === false || $startingMileage < (float) $tripBooking['current_mileage']) {
            flash('Starting mileage must be at least the vehicle’s current recorded mileage.', 'error');
            redirect('trips');
        }
        $pdo->beginTransaction();
        $pdo->prepare(
            'INSERT INTO trips (booking_id, departure_time, starting_mileage)
             VALUES (:booking_id, NOW(), :mileage)'
        )->execute(['booking_id' => $bookingId, 'mileage' => $startingMileage]);
        $updateBooking = $pdo->prepare('UPDATE bookings SET status = \'in_progress\' WHERE id = :id');
        $updateBooking->execute(['id' => $bookingId]);
        audit($pdo, (int) currentUser()['id'], 'trip_started', 'booking', $bookingId);
        $pdo->commit();
        flash('Trip started.');
    // Save arrival details only when the trip is currently in progress.
    } elseif ($action === 'complete' && $tripBooking['status'] === 'in_progress') {
        $trip = $pdo->prepare('SELECT starting_mileage FROM trips WHERE booking_id = :id');
        $trip->execute(['id' => $bookingId]);
        $startingMileage = (float) $trip->fetchColumn();
        $endingMileage = filter_var($_POST['ending_mileage'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($endingMileage === false || $endingMileage < $startingMileage) {
            flash('Ending mileage must be equal to or greater than the starting mileage.', 'error');
            redirect('trips');
        }
        $pdo->beginTransaction();
        $remarks = postString('remarks', 2000);
        if (!$remarks) {
            $remarks = null;
        }
        $updateTrip = $pdo->prepare(
            'UPDATE trips SET arrival_time = NOW(), ending_mileage = :mileage,
             remarks = :remarks, completed_at = NOW() WHERE booking_id = :booking_id'
        );
        $updateTrip->execute([
            'mileage' => $endingMileage,
            'remarks' => $remarks,
            'booking_id' => $bookingId,
        ]);
        $updateVehicle = $pdo->prepare('UPDATE vehicles SET current_mileage = :mileage WHERE id = :id');
        $updateVehicle->execute([
            'mileage' => $endingMileage,
            'id' => $tripBooking['vehicle_id'],
        ]);
        $updateBooking = $pdo->prepare('UPDATE bookings SET status = \'completed\' WHERE id = :id');
        $updateBooking->execute(['id' => $bookingId]);
        audit($pdo, (int) currentUser()['id'], 'trip_completed', 'booking', $bookingId);
        $pdo->commit();
        flash('Trip completed and vehicle mileage updated.');
    } else {
        flash('That trip action is not valid for the current status.', 'error');
    }
    redirect('trips');
}
