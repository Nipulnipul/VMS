<?php
$bookingId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$bookingQuery = $pdo->prepare(
    'SELECT b.*, u.full_name AS requester_name FROM bookings b
     JOIN users u ON u.id = b.requester_id WHERE b.id = :id'
);
$bookingQuery->execute(['id' => $bookingId]);
$booking = $bookingQuery->fetch();
if (!$booking || $booking['status'] !== 'approved') {
    echo '<section class="panel"><h2>Request is unavailable</h2><p>This request is missing or has already changed status.</p></section>';
} else {
    $availableVehicles = $pdo->prepare(
        'SELECT v.* FROM vehicles v WHERE v.status = \'available\'
         AND NOT EXISTS (
             SELECT 1 FROM assignments a JOIN bookings b ON b.id = a.booking_id
             WHERE a.vehicle_id = v.id AND b.status IN (\'assigned\', \'in_progress\')
               AND b.travel_start < :expected_return AND b.expected_return > :travel_start
         ) ORDER BY v.registration_number'
    );
    $availableVehicles->execute([
        'expected_return' => $booking['expected_return'],
        'travel_start' => $booking['travel_start'],
    ]);
    $vehicles = $availableVehicles->fetchAll();
    $availableAssistants = $pdo->prepare(
        'SELECT ta.* FROM transport_assistants ta WHERE ta.status = \'available\'
         AND NOT EXISTS (
             SELECT 1 FROM assignments a JOIN bookings b ON b.id = a.booking_id
             WHERE a.assistant_id = ta.id AND b.status IN (\'assigned\', \'in_progress\')
               AND b.travel_start < :expected_return AND b.expected_return > :travel_start
         ) ORDER BY ta.full_name'
    );
    $availableAssistants->execute([
        'expected_return' => $booking['expected_return'],
        'travel_start' => $booking['travel_start'],
    ]);
    $assistants = $availableAssistants->fetchAll();
    ?>
    <section class="panel form-panel">
        <p class="eyebrow">Request #<?= (int) $booking['id'] ?></p>
        <h2>Assign vehicle and Transport Assistant</h2>
        <dl class="details-grid">
            <div><dt>Requested by</dt><dd><?= e($booking['requester_name']) ?></dd></div>
            <div><dt>Travel period</dt><dd><?= e(formatDateTime($booking['travel_start'])) ?> – <?= e(formatDateTime($booking['expected_return'])) ?></dd></div>
            <div><dt>Route</dt><dd><?= e($booking['pickup_location']) ?> to <?= e($booking['destination']) ?></dd></div>
            <div><dt>Purpose</dt><dd><?= e($booking['purpose']) ?></dd></div>
        </dl>
        <?php if (!$vehicles || !$assistants): ?>
            <p class="notice notice-error">There must be at least one available vehicle and one available Transport Assistant for this time period.</p>
        <?php else: ?>
            <form method="post" action="index.php?page=assign" class="form-grid">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                <label>Vehicle <select name="vehicle_id" required><?php foreach ($vehicles as $vehicle): ?><option value="<?= (int) $vehicle['id'] ?>"><?= e($vehicle['registration_number']) ?> · <?= e($vehicle['vehicle_type']) ?></option><?php endforeach; ?></select></label>
                <label>Transport Assistant <select name="assistant_id" required><?php foreach ($assistants as $assistant): ?><option value="<?= (int) $assistant['id'] ?>"><?= e($assistant['full_name']) ?> · <?= e($assistant['service_number']) ?></option><?php endforeach; ?></select></label>
                <div class="form-actions full-width"><button class="button" type="submit">Confirm assignment</button><a class="button button-secondary" href="index.php?page=requests">Cancel</a></div>
            </form>
        <?php endif; ?>
    </section>
    <?php
}
