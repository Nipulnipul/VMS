<?php
$sql = 'SELECT b.id, b.travel_start, b.expected_return, b.pickup_location,
               b.destination, b.status, b.requester_id,
               requester.full_name AS requester_name,
               v.registration_number, ta.full_name AS assistant_name,
               a.assigned_at
        FROM assignments a
        JOIN bookings b ON b.id = a.booking_id
        JOIN users requester ON requester.id = b.requester_id
        JOIN vehicles v ON v.id = a.vehicle_id
        JOIN transport_assistants ta ON ta.id = a.assistant_id';
$parameters = [];
if (currentUser()['role'] === 'transport_assistant') {
    $sql .= ' WHERE a.assistant_id = :assistant_id';
    $parameters['assistant_id'] = currentUser()['assistant_id'];
}
$sql .= ' ORDER BY a.assigned_at DESC';
$statement = $pdo->prepare($sql);
$statement->execute($parameters);
$assignments = $statement->fetchAll();
?>
<section class="panel">
    <div class="section-heading">
        <div>
            <p class="eyebrow">RESOURCE ALLOCATION</p>
            <h2>Vehicle and assistant assignments</h2>
            <p>Assignments linked to approved transport requests.</p>
        </div>
        <?php if (hasRole(['administrator', 'transport_officer'])): ?>
            <a class="button button-secondary" href="index.php?page=requests">Review requests <?= icon('arrow') ?></a>
        <?php endif; ?>
    </div>
    <?php if (!$assignments): ?>
        <p class="empty-state">No vehicle assignments have been recorded.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table" data-enhanced-table>
                <thead><tr><th>Reference</th><th>Requester</th><th>Vehicle</th><th>Transport Assistant</th><th>Travel period</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($assignments as $assignment): ?>
                        <tr data-searchable-row>
                            <td><span class="reference-number">TR-<?= str_pad((string) $assignment['id'], 5, '0', STR_PAD_LEFT) ?></span></td>
                            <td><?= e($assignment['requester_name']) ?></td>
                            <td><?= e($assignment['registration_number']) ?></td>
                            <td><?= e($assignment['assistant_name']) ?></td>
                            <td><?= e(formatDateTime($assignment['travel_start'])) ?><br><span class="muted">until <?= e(formatDateTime($assignment['expected_return'])) ?></span></td>
                            <td><span class="status status-<?= e($assignment['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $assignment['status']))) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
