<?php
$tripSql = 'SELECT b.id, b.travel_start, b.expected_return, b.pickup_location, b.destination,
                  b.status, a.assistant_id, v.registration_number, ta.full_name AS assistant_name,
                  t.departure_time, t.arrival_time, t.starting_mileage, t.ending_mileage
           FROM bookings b JOIN assignments x ON x.booking_id = b.id
           JOIN vehicles v ON v.id = x.vehicle_id
           JOIN transport_assistants ta ON ta.id = x.assistant_id
           JOIN (SELECT booking_id, assistant_id FROM assignments) a ON a.booking_id = b.id
           LEFT JOIN trips t ON t.booking_id = b.id
           WHERE b.status IN (\'assigned\', \'in_progress\', \'completed\')';
$tripParameters = [];
if (currentUser()['role'] === 'transport_assistant') {
    $tripSql .= ' AND a.assistant_id = :assistant_id';
    $tripParameters['assistant_id'] = currentUser()['assistant_id'];
}
$tripSql .= ' ORDER BY b.travel_start DESC';
$tripStatement = $pdo->prepare($tripSql);
$tripStatement->execute($tripParameters);
$trips = $tripStatement->fetchAll();
?>
<section class="panel">
    <div class="section-heading"><div><h2>Assigned and completed trips</h2><p>Record departure and arrival details for each assignment.</p></div></div>
    <?php if (!$trips): ?><p class="empty-state">There are no assigned trips yet.</p><?php else: ?>
        <div class="table-wrap"><table class="data-table" data-enhanced-table><thead><tr><th>Request</th><th>Vehicle / assistant</th><th>Route</th><th>Travel time</th><th>Status and action</th></tr></thead><tbody>
        <?php foreach ($trips as $trip): ?>
            <tr data-searchable-row>
                <td>#<?= (int) $trip['id'] ?></td>
                <td><?= e($trip['registration_number']) ?><br><span class="muted"><?= e($trip['assistant_name']) ?></span></td>
                <td><?= e($trip['pickup_location']) ?><br><span class="muted">to <?= e($trip['destination']) ?></span></td>
                <td><?= e(formatDateTime($trip['travel_start'])) ?><br><span class="muted">until <?= e(formatDateTime($trip['expected_return'])) ?></span></td>
                <td>
                    <span class="status status-<?= e($trip['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $trip['status']))) ?></span>
                    <?php if ($trip['status'] === 'assigned'): ?>
                        <form method="post" action="index.php?page=trips" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="booking_id" value="<?= (int) $trip['id'] ?>"><input type="hidden" name="trip_action" value="start">
                            <label class="compact-label">Starting mileage <input type="number" name="starting_mileage" min="0" step="0.1" required></label>
                            <button class="text-button" type="submit">Start trip</button>
                        </form>
                    <?php elseif ($trip['status'] === 'in_progress'): ?>
                        <form method="post" action="index.php?page=trips" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="booking_id" value="<?= (int) $trip['id'] ?>"><input type="hidden" name="trip_action" value="complete">
                            <label class="compact-label">Ending mileage <input type="number" name="ending_mileage" min="<?= e($trip['starting_mileage']) ?>" step="0.1" required></label>
                            <label class="compact-label">Remarks <input name="remarks" maxlength="500"></label>
                            <button class="text-button" type="submit">Complete trip</button>
                        </form>
                    <?php else: ?>
                        <span class="muted">Mileage: <?= e($trip['starting_mileage']) ?> → <?= e($trip['ending_mileage']) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
