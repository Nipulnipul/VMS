<?php
$sql = 'SELECT b.*, u.full_name AS requester_name, a.vehicle_id, a.assistant_id
        FROM bookings b JOIN users u ON u.id = b.requester_id
        LEFT JOIN assignments a ON a.booking_id = b.id';
$parameters = [];
if (currentUser()['role'] === 'requesting_user') {
    $sql .= ' WHERE b.requester_id = :requester_id';
    $parameters['requester_id'] = currentUser()['id'];
} elseif (currentUser()['role'] === 'transport_assistant') {
    $sql .= ' WHERE a.assistant_id = :assistant_id';
    $parameters['assistant_id'] = currentUser()['assistant_id'];
}
$sql .= ' ORDER BY b.created_at DESC';
$statement = $pdo->prepare($sql);
$statement->execute($parameters);
$bookings = $statement->fetchAll();
?>
<section class="panel">
    <div class="section-heading">
        <div>
            <h2>Request history</h2>
            <p>Track requests from submission through completion.</p>
        </div>
        <?php if (hasRole(['requesting_user', 'administrator'])): ?>
            <a class="button" href="index.php?page=new-request">Create request</a>
        <?php endif; ?>
    </div>
    <div class="table-controls">
        <p><?= count($bookings) ?> request<?= count($bookings) === 1 ? '' : 's' ?> on record</p>
        <label class="filter-control">Status
            <select id="status-filter">
                <option value="">All statuses</option>
                <?php foreach (['submitted', 'under_review', 'approved', 'rejected', 'assigned', 'in_progress', 'completed', 'cancelled'] as $status): ?>
                    <option value="<?= e($status) ?>"><?= e(ucwords(str_replace('_', ' ', $status))) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <?php if (!$bookings): ?>
        <p class="empty-state">No transport requests are available.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table" data-enhanced-table>
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Requester</th>
                        <th>Travel period</th>
                        <th>Route and purpose</th>
                        <th>Passengers</th>
                        <th>Status</th>
                        <?php if (hasRole(['administrator', 'transport_officer'])): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
        <?php foreach ($bookings as $booking): ?>
            <tr data-searchable-row data-status="<?= e($booking['status']) ?>">
                <td>#<?= (int) $booking['id'] ?></td>
                <td><?= e($booking['requester_name']) ?></td>
                <td>
                    <?= e(formatDateTime($booking['travel_start'])) ?><br>
                    <span class="muted">until <?= e(formatDateTime($booking['expected_return'])) ?></span>
                </td>
                <td>
                    <?= e($booking['pickup_location']) ?><br>
                    <span class="muted">to <?= e($booking['destination']) ?></span>
                    <details class="request-details">
                        <summary>Purpose and details</summary>
                        <p><?= nl2br(e($booking['purpose'])) ?></p>
                        <?php if ($booking['passenger_information']): ?>
                            <p class="muted"><?= e($booking['passenger_information']) ?></p>
                        <?php endif; ?>
                    </details>
                </td>
                <td><?= (int) $booking['passenger_count'] ?></td>
                <td>
                    <span class="status status-<?= e($booking['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $booking['status']))) ?></span>
                    <?php if ($booking['decision_reason']): ?>
                        <p class="muted reason-text">Reason: <?= e($booking['decision_reason']) ?></p>
                    <?php endif; ?>
                </td>
                <?php if (hasRole(['administrator', 'transport_officer'])): ?>
                    <td class="row-actions">
                        <?php if (in_array($booking['status'], ['submitted', 'under_review'], true)): ?>
                            <form method="post" action="index.php?page=requests">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                <input type="hidden" name="decision" value="approve">
                                <button class="text-button" type="submit">Approve</button>
                            </form>
                            <form class="reject-form" method="post" action="index.php?page=requests">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                <input type="hidden" name="decision" value="reject">
                                <input name="decision_reason" placeholder="Rejection reason" aria-label="Rejection reason" required>
                                <button class="text-button text-danger" type="submit">Reject</button>
                            </form>
                        <?php elseif ($booking['status'] === 'approved'): ?>
                            <a class="text-button" href="index.php?page=assign&amp;id=<?= (int) $booking['id'] ?>">Assign</a>
                        <?php elseif (in_array($booking['status'], ['assigned', 'in_progress'], true)): ?>
                            <a class="text-button" href="index.php?page=trips">View trip</a>
                        <?php else: ?>
                            <span class="muted">—</span>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
