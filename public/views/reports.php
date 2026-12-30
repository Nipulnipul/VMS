<?php
$counts = $pdo->query('SELECT status, COUNT(*) AS total FROM bookings GROUP BY status')->fetchAll();
$statusTotals = [];
foreach ($counts as $count) {
    $statusTotals[$count['status']] = (int) $count['total'];
}
$fleetTotal = (int) $pdo->query('SELECT COUNT(*) FROM vehicles')->fetchColumn();
$availableFleet = (int) $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'available'")->fetchColumn();
$completedTrips = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();
$dueMaintenance = $pdo->query(
    'SELECT v.registration_number, m.maintenance_type, m.next_due_date, m.next_due_mileage,
            v.current_mileage
     FROM maintenance_records m JOIN vehicles v ON v.id = m.vehicle_id
     WHERE (m.next_due_date IS NOT NULL AND m.next_due_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY))
        OR (m.next_due_mileage IS NOT NULL AND m.next_due_mileage <= v.current_mileage)
     ORDER BY m.next_due_date LIMIT 20'
)->fetchAll();
$vehicleUsage = $pdo->query(
    'SELECT v.registration_number, v.vehicle_type,
            COUNT(t.id) AS completed_trip_count,
            COALESCE(SUM(t.ending_mileage - t.starting_mileage), 0) AS distance_km
     FROM vehicles v
     LEFT JOIN assignments a ON a.vehicle_id = v.id
     LEFT JOIN bookings b ON b.id = a.booking_id AND b.status = \'completed\'
     LEFT JOIN trips t ON t.booking_id = b.id
     GROUP BY v.id, v.registration_number, v.vehicle_type
     ORDER BY completed_trip_count DESC, v.registration_number'
)->fetchAll();
?>
<section class="metrics">
    <article class="metric-card"><span>Total vehicles</span><strong><?= $fleetTotal ?></strong></article>
    <article class="metric-card"><span>Available vehicles</span><strong><?= $availableFleet ?></strong></article>
    <article class="metric-card"><span>Pending requests</span><strong><?= $statusTotals['submitted'] ?? 0 ?></strong></article>
    <article class="metric-card"><span>Completed trips</span><strong><?= $completedTrips ?></strong></article>
</section>
<section class="panel">
    <div class="section-heading"><div><h2>Vehicle usage</h2><p>Completed trips and recorded distance by vehicle.</p></div></div>
    <?php if (!$vehicleUsage): ?><p class="empty-state">Add vehicles to see usage information.</p><?php else: ?>
        <div class="table-wrap"><table class="data-table" data-enhanced-table><thead><tr><th>Vehicle</th><th>Completed trips</th><th>Recorded distance</th></tr></thead><tbody>
        <?php foreach ($vehicleUsage as $vehicle): ?>
            <tr data-searchable-row>
                <td><?= e($vehicle['registration_number']) ?><br><span class="muted"><?= e($vehicle['vehicle_type']) ?></span></td>
                <td><?= (int) $vehicle['completed_trip_count'] ?></td>
                <td><?= e(number_format((float) $vehicle['distance_km'], 1)) ?> km</td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<section class="panel">
    <div class="section-heading"><div><h2>Booking status summary</h2><p>Current request counts grouped by workflow state.</p></div></div>
    <div class="metrics compact-metrics">
        <?php foreach (['submitted', 'approved', 'rejected', 'assigned', 'in_progress', 'completed', 'cancelled'] as $status): ?>
            <article class="metric-card"><span><?= e(ucwords(str_replace('_', ' ', $status))) ?></span><strong><?= $statusTotals[$status] ?? 0 ?></strong></article>
        <?php endforeach; ?>
    </div>
</section>
<section class="panel">
    <div class="section-heading"><div><h2>Maintenance due soon or overdue</h2><p>Based on the next due date or the vehicle's current mileage.</p></div></div>
    <?php if (!$dueMaintenance): ?><p class="empty-state">No maintenance due is recorded.</p><?php else: ?>
        <div class="table-wrap"><table class="data-table" data-enhanced-table><thead><tr><th>Vehicle</th><th>Last maintenance type</th><th>Next due date</th><th>Next due mileage</th></tr></thead><tbody>
        <?php foreach ($dueMaintenance as $record): ?>
            <tr data-searchable-row><td><?= e($record['registration_number']) ?></td><td><?= e($record['maintenance_type']) ?></td><td><?= e($record['next_due_date'] ?: '—') ?></td><td><?= e($record['next_due_mileage'] ?: '—') ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
