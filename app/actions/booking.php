<?php
declare(strict_types=1);

// Process an approval or rejection submitted from the requests page.
if ($page === 'requests' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['administrator', 'transport_officer']);
    verifyCsrf();
    $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
    $decision = postString('decision', 20);
    $reason = postString('decision_reason', 500);
    if (!$bookingId || !in_array($decision, ['approve', 'reject'], true)
        || ($decision === 'reject' && $reason === '')) {
        flash('Select a valid decision and include a reason when rejecting.', 'error');
        redirect('requests');
    }
    // Store the matching status and confirmation text for the chosen decision.
    if ($decision === 'approve') {
        $newStatus = 'approved';
        $confirmationMessage = 'Request approved.';
    } else {
        $newStatus = 'rejected';
        $confirmationMessage = 'Request rejected.';
    }
    $decisionReason = null;
    if ($reason) {
        $decisionReason = $reason;
    }
    $statement = $pdo->prepare(
        'UPDATE bookings SET status = :status, decision_reason = :reason
         WHERE id = :id AND status IN (\'submitted\', \'under_review\')'
    );
    $statement->execute([
        'status' => $newStatus,
        'reason' => $decisionReason,
        'id' => $bookingId,
    ]);
    if ($statement->rowCount() !== 1) {
        flash('This request has already been reviewed.', 'error');
    } else {
        audit($pdo, (int) currentUser()['id'], 'request_' . $decision, 'booking', $bookingId, $decisionReason);
        flash($confirmationMessage);
    }
    redirect('requests');
}

// Assign an approved booking to an available vehicle and assistant.
if ($page === 'assign' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireRole(['administrator', 'transport_officer']);
    verifyCsrf();
    $bookingId = filter_var($_POST['booking_id'] ?? null, FILTER_VALIDATE_INT);
    $vehicleId = filter_var($_POST['vehicle_id'] ?? null, FILTER_VALIDATE_INT);
    $assistantId = filter_var($_POST['assistant_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$bookingId || !$vehicleId || !$assistantId) {
        flash('Choose an available vehicle and Transport Assistant.', 'error');
        redirect('requests');
    }

    try {
        $pdo->beginTransaction();
        $bookingQuery = $pdo->prepare('SELECT * FROM bookings WHERE id = :id FOR UPDATE');
        $bookingQuery->execute(['id' => $bookingId]);
        $booking = $bookingQuery->fetch();
        if (!$booking || $booking['status'] !== 'approved') {
            throw new RuntimeException('Only approved requests can be assigned.');
        }

        // Lock the selected resources, then check their scheduled bookings before assigning.
        $vehicleQuery = $pdo->prepare('SELECT * FROM vehicles WHERE id = :id FOR UPDATE');
        $vehicleQuery->execute(['id' => $vehicleId]);
        $vehicle = $vehicleQuery->fetch();
        $assistantQuery = $pdo->prepare('SELECT * FROM transport_assistants WHERE id = :id FOR UPDATE');
        $assistantQuery->execute(['id' => $assistantId]);
        $assistant = $assistantQuery->fetch();
        if (!$vehicle || $vehicle['status'] !== 'available' || !$assistant || $assistant['status'] !== 'available') {
            throw new RuntimeException('The selected vehicle or assistant is not available.');
        }

        $conflictQuery = $pdo->prepare(
            'SELECT COUNT(*) FROM assignments a
             JOIN bookings b ON b.id = a.booking_id
             WHERE (a.vehicle_id = :vehicle_id OR a.assistant_id = :assistant_id)
               AND b.status IN (\'assigned\', \'in_progress\')
               AND b.travel_start < :expected_return
               AND b.expected_return > :travel_start'
        );
        $conflictQuery->execute([
            'vehicle_id' => $vehicleId,
            'assistant_id' => $assistantId,
            'expected_return' => $booking['expected_return'],
            'travel_start' => $booking['travel_start'],
        ]);
        if ((int) $conflictQuery->fetchColumn() > 0) {
            throw new RuntimeException('That vehicle or assistant has an overlapping assignment.');
        }

        $insertAssignment = $pdo->prepare(
            'INSERT INTO assignments (booking_id, vehicle_id, assistant_id, assigned_by)
             VALUES (:booking_id, :vehicle_id, :assistant_id, :assigned_by)'
        );
        $insertAssignment->execute([
            'booking_id' => $bookingId,
            'vehicle_id' => $vehicleId,
            'assistant_id' => $assistantId,
            'assigned_by' => currentUser()['id'],
        ]);
        $updateBooking = $pdo->prepare('UPDATE bookings SET status = \'assigned\' WHERE id = :id');
        $updateBooking->execute(['id' => $bookingId]);
        audit($pdo, (int) currentUser()['id'], 'booking_assigned', 'booking', $bookingId);
        $pdo->commit();
        flash('Vehicle and Transport Assistant assigned.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof RuntimeException) {
            flash($exception->getMessage(), 'error');
        } else {
            flash('The assignment could not be saved.', 'error');
        }
    }
    redirect('requests');
}
