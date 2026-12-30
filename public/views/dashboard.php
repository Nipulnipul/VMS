<?php
$role = currentUser()['role'];
$userId = (int) currentUser()['id'];
$assistantId = 0;
if (currentUser()['assistant_id']) {
    $assistantId = (int) currentUser()['assistant_id'];
}
$isFleetManager = in_array($role, ['administrator', 'transport_officer'], true);
$cards = [];
$recentBookings = [];
$monthlyRequests = [];
$bookingStatuses = [];
$vehicleUsage = [];
$monthlyTrips = [];
$fleetStatus = [];

if ($isFleetManager) {
    $vehicleCounts = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(status = 'available') AS available,
                SUM(status = 'maintenance') AS maintenance
         FROM vehicles"
    )->fetch();

    $bookingCounts = $pdo->query(
        "SELECT COUNT(*) AS total,
                SUM(status IN ('submitted', 'under_review')) AS pending,
                SUM(status = 'approved') AS approved,
                SUM(status = 'in_progress') AS active,
                SUM(status = 'completed') AS completed
         FROM bookings"
    )->fetch();

    $cards = [
        ['Total vehicles', (int) $vehicleCounts['total'], 'Registered fleet', 'vehicle', 'gold'],
        ['Available vehicles', (int) $vehicleCounts['available'], 'Ready for assignment', 'vehicle', 'teal'],
        ['Under maintenance', (int) $vehicleCounts['maintenance'], 'Marked unavailable', 'maintenance', 'orange'],
        ['Transport requests', (int) $bookingCounts['total'], 'All recorded requests', 'booking', 'cyan'],
        ['Pending approvals', (int) $bookingCounts['pending'], 'Awaiting officer review', 'booking', 'amber'],
        ['Approved bookings', (int) $bookingCounts['approved'], 'Ready for assignment', 'trip', 'green'],
        ['Active trips', (int) $bookingCounts['active'], 'Currently in progress', 'trip', 'blue'],
        ['Completed trips', (int) $bookingCounts['completed'], 'Journey records complete', 'report', 'green'],
    ];

    // Fill missing months with zero so the chart always reflects the last six calendar months.
    $monthStart = new DateTimeImmutable('first day of this month');
    $monthIndex = [];
    for ($offset = 5; $offset >= 0; $offset--) {
        $month = $monthStart->modify('-' . $offset . ' months');
        $key = $month->format('Y-m');
        $monthIndex[$key] = ['label' => $month->format('M'), 'value' => 0];
    }

    $monthlyQuery = $pdo->query(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month_key, COUNT(*) AS total
         FROM bookings
         WHERE created_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
         GROUP BY month_key ORDER BY month_key"
    );
    foreach ($monthlyQuery->fetchAll() as $row) {
        if (isset($monthIndex[$row['month_key']])) {
            $monthIndex[$row['month_key']]['value'] = (int) $row['total'];
        }
    }
    $monthlyRequests = array_values($monthIndex);

    $statusRows = $pdo->query(
        'SELECT status, COUNT(*) AS total FROM bookings GROUP BY status'
    )->fetchAll();
    foreach ($statusRows as $row) {
        $bookingStatuses[$row['status']] = (int) $row['total'];
    }
    $statusOrder = ['submitted', 'under_review', 'approved', 'rejected', 'assigned', 'in_progress', 'completed', 'cancelled'];
    foreach ($statusOrder as $status) {
        $bookingStatuses[$status] = $bookingStatuses[$status] ?? 0;
    }

    $usageRows = $pdo->query(
        "SELECT v.registration_number,
                COUNT(t.id) AS trip_count,
                COALESCE(SUM(t.ending_mileage - t.starting_mileage), 0) AS distance
         FROM vehicles v
         LEFT JOIN assignments a ON a.vehicle_id = v.id
         LEFT JOIN bookings b ON b.id = a.booking_id AND b.status = 'completed'
         LEFT JOIN trips t ON t.booking_id = b.id
         GROUP BY v.id, v.registration_number
         ORDER BY distance DESC, trip_count DESC
         LIMIT 5"
    )->fetchAll();
    foreach ($usageRows as $row) {
        $vehicleUsage[] = [
            'label' => $row['registration_number'],
            'value' => (float) $row['distance'],
            'detail' => (int) $row['trip_count'] . ' trips',
        ];
    }

    $fleetRows = $pdo->query(
        'SELECT status, COUNT(*) AS total FROM vehicles GROUP BY status'
    )->fetchAll();
    foreach ($fleetRows as $row) {
        $fleetStatus[$row['status']] = (int) $row['total'];
    }

    $tripMonthMap = $monthIndex;
    foreach ($tripMonthMap as $key => $month) {
        $tripMonthMap[$key]['value'] = 0;
    }
    $tripMonthQuery = $pdo->query(
        "SELECT DATE_FORMAT(completed_at, '%Y-%m') AS month_key, COUNT(*) AS total
         FROM trips
         WHERE completed_at IS NOT NULL
           AND completed_at >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 5 MONTH)
         GROUP BY month_key ORDER BY month_key"
    );
    foreach ($tripMonthQuery->fetchAll() as $row) {
        if (isset($tripMonthMap[$row['month_key']])) {
            $tripMonthMap[$row['month_key']]['value'] = (int) $row['total'];
        }
    }
    $monthlyTrips = array_values($tripMonthMap);

    $recentStatement = $pdo->query(
        'SELECT b.id, b.travel_start, b.destination, b.status, u.full_name
         FROM bookings b JOIN users u ON u.id = b.requester_id
         ORDER BY b.created_at DESC LIMIT 6'
    );
    $recentBookings = $recentStatement->fetchAll();
} elseif ($role === 'requesting_user') {
    $counts = $pdo->prepare(
        "SELECT COUNT(*) AS total,
                SUM(status IN ('submitted', 'under_review')) AS pending,
                SUM(status IN ('approved', 'assigned', 'in_progress')) AS approved,
                SUM(status = 'completed') AS completed
         FROM bookings WHERE requester_id = :user_id"
    );
    $counts->execute(['user_id' => $userId]);
    $requestCounts = $counts->fetch();
    $cards = [
        ['My requests', (int) $requestCounts['total'], 'Requests submitted by you', 'booking', 'gold'],
        ['Pending review', (int) $requestCounts['pending'], 'Waiting for a decision', 'booking', 'amber'],
        ['In progress', (int) $requestCounts['approved'], 'Approved or assigned', 'trip', 'blue'],
        ['Completed', (int) $requestCounts['completed'], 'Trips completed', 'report', 'green'],
    ];

    $statusQuery = $pdo->prepare(
        'SELECT status, COUNT(*) AS total FROM bookings WHERE requester_id = :user_id GROUP BY status'
    );
    $statusQuery->execute(['user_id' => $userId]);
    foreach ($statusQuery->fetchAll() as $row) {
        $bookingStatuses[$row['status']] = (int) $row['total'];
    }

    $recentQuery = $pdo->prepare(
        'SELECT id, travel_start, destination, status, :name AS full_name
         FROM bookings WHERE requester_id = :user_id ORDER BY created_at DESC LIMIT 6'
    );
    $recentQuery->execute(['name' => currentUser()['full_name'], 'user_id' => $userId]);
    $recentBookings = $recentQuery->fetchAll();
} else {
    $counts = $pdo->prepare(
        'SELECT b.status, COUNT(*) AS total
         FROM assignments a JOIN bookings b ON b.id = a.booking_id
         WHERE a.assistant_id = :assistant_id GROUP BY b.status'
    );
    $counts->execute(['assistant_id' => $assistantId]);
    $assistantCounts = [];
    foreach ($counts->fetchAll() as $row) {
        $assistantCounts[$row['status']] = (int) $row['total'];
    }
    $cards = [
        ['Assigned trips', $assistantCounts['assigned'] ?? 0, 'Waiting to begin', 'trip', 'cyan'],
        ['Trips in progress', $assistantCounts['in_progress'] ?? 0, 'Currently underway', 'trip', 'blue'],
        ['Completed trips', $assistantCounts['completed'] ?? 0, 'Journey records complete', 'report', 'green'],
    ];

    $recentQuery = $pdo->prepare(
        'SELECT b.id, b.travel_start, b.destination, b.status, u.full_name
         FROM bookings b JOIN users u ON u.id = b.requester_id
         JOIN assignments a ON a.booking_id = b.id
         WHERE a.assistant_id = :assistant_id
         ORDER BY b.travel_start DESC LIMIT 6'
    );
    $recentQuery->execute(['assistant_id' => $assistantId]);
    $recentBookings = $recentQuery->fetchAll();
}

$hour = (int) date('G');
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 18) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}
$maxRequestValue = max(1, ...array_column($monthlyRequests, 'value'));
$maxVehicleValue = max(1, ...array_column($vehicleUsage, 'value'));
$maxTripValue = max(1, ...array_column($monthlyTrips, 'value'));
$statusColors = [
    'submitted' => 'amber',
    'under_review' => 'amber',
    'approved' => 'green',
    'rejected' => 'red',
    'assigned' => 'cyan',
    'in_progress' => 'blue',
    'completed' => 'green',
    'cancelled' => 'grey',
];

if ($role === 'requesting_user') {
    $recentHeading = 'My recent requests';
    $recentPage = 'requests';
    $recentPageLabel = 'requests';
} elseif ($role === 'transport_assistant') {
    $recentHeading = 'My assigned trips';
    $recentPage = 'trips';
    $recentPageLabel = 'trips';
} else {
    $recentHeading = 'Recent transport requests';
    $recentPage = 'requests';
    $recentPageLabel = 'requests';
}
?>
<section class="dashboard-welcome">
    <div>
        <p class="eyebrow">Naval logistics command</p>
        <h2><?= e(strtoupper($greeting)) ?>, <?= e(strtoupper(explode(' ', trim(currentUser()['full_name']))[0])) ?></h2>
        <p>Naval Transport Operations Overview</p>
    </div>
    <div class="welcome-mark"><?= icon('vehicle') ?><span>OPERATIONS<br><strong>READY</strong></span></div>
</section>

<section class="metrics dashboard-metrics" aria-label="Operational statistics">
    <?php foreach ($cards as [$label, $value, $description, $symbol, $tone]): ?>
        <article class="metric-card metric-<?= e($tone) ?>">
            <div class="metric-topline"><span><?= e($label) ?></span><span class="metric-icon"><?= icon($symbol) ?></span></div>
            <strong><?= (int) $value ?></strong>
            <small><?= e($description) ?></small>
        </article>
    <?php endforeach; ?>
</section>

<?php if ($isFleetManager): ?>
    <section class="analytics-grid" aria-label="Transport analytics">
        <article class="panel chart-card chart-wide">
            <div class="section-heading">
                <div><p class="eyebrow">DEMAND TREND</p><h2>Monthly transport requests</h2><p>Requests created in the last six calendar months.</p></div>
                <span class="chart-period">6 MONTHS</span>
            </div>
            <?php if (array_sum(array_column($monthlyRequests, 'value')) === 0): ?>
                <p class="empty-state">No request history is available for this period.</p>
            <?php else: ?>
                <div class="bar-chart" role="img" aria-label="Monthly transport request totals">
                    <?php foreach ($monthlyRequests as $month): ?>
                        <?php $barHeight = (int) max(4, round(((int) $month['value'] / $maxRequestValue) * 100)); ?>
                        <div class="bar-column"><strong><?= (int) $month['value'] ?></strong><span class="bar-track"><i class="bar-fill bar-gold" style="height: <?= $barHeight ?>%"></i></span><small><?= e($month['label']) ?></small></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>

        <article class="panel chart-card">
            <div class="section-heading">
                <div><p class="eyebrow">FLEET ACTIVITY</p><h2>Vehicle utilisation</h2><p>Recorded distance from completed trips.</p></div>
            </div>
            <?php if (!$vehicleUsage || array_sum(array_column($vehicleUsage, 'value')) === 0): ?>
                <p class="empty-state">Completed mileage will appear here.</p>
            <?php else: ?>
                <div class="horizontal-chart">
                    <?php foreach ($vehicleUsage as $vehicle): ?>
                        <?php $width = (int) max(3, round(($vehicle['value'] / $maxVehicleValue) * 100)); ?>
                        <div class="horizontal-bar-row"><div class="bar-label"><strong><?= e($vehicle['label']) ?></strong><span><?= e($vehicle['detail']) ?> · <?= e(number_format($vehicle['value'], 1)) ?> km</span></div><span class="horizontal-track"><i class="horizontal-fill bar-cyan" style="width: <?= $width ?>%"></i></span></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>

        <article class="panel chart-card">
            <div class="section-heading">
                <div><p class="eyebrow">BOOKING WORKFLOW</p><h2>Request status</h2><p>Current distribution of all requests.</p></div>
            </div>
            <?php if (array_sum($bookingStatuses) === 0): ?>
                <p class="empty-state">Booking status data will appear here.</p>
            <?php else: ?>
                <div class="status-chart-list">
                    <?php foreach ($bookingStatuses as $status => $count): ?>
                        <?php if ($count > 0): ?>
                            <div class="status-chart-item"><span class="status-led led-<?= e($statusColors[$status] ?? 'grey') ?>"></span><span><?= e(ucwords(str_replace('_', ' ', $status))) ?></span><strong><?= (int) $count ?></strong></div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>

        <article class="panel chart-card">
            <div class="section-heading">
                <div><p class="eyebrow">FLEET CONDITION</p><h2>Maintenance overview</h2><p>Current vehicle availability by recorded status.</p></div>
            </div>
            <?php if (!$fleetStatus): ?>
                <p class="empty-state">Vehicle status data will appear here.</p>
            <?php else: ?>
                <?php foreach ($fleetStatus as $status => $count): ?>
                    <?php
                    $statusDotColor = 'grey';
                    if ($status === 'maintenance') {
                        $statusDotColor = 'orange';
                    } elseif ($status === 'available') {
                        $statusDotColor = 'teal';
                    }
                    ?>
                    <div class="fleet-status-row">
                        <span class="status-dot status-dot-<?= e($statusDotColor) ?>"></span>
                        <span><?= e(ucfirst(str_replace('_', ' ', $status))) ?></span>
                        <strong><?= (int) $count ?></strong>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </article>

        <article class="panel chart-card chart-wide">
            <div class="section-heading">
                <div><p class="eyebrow">JOURNEY HISTORY</p><h2>Monthly completed trips</h2><p>Trip records completed in the last six calendar months.</p></div>
                <span class="chart-period">6 MONTHS</span>
            </div>
            <?php if (array_sum(array_column($monthlyTrips, 'value')) === 0): ?>
                <p class="empty-state">No completed trips are available for this period.</p>
            <?php else: ?>
                <div class="bar-chart" role="img" aria-label="Monthly completed trip totals">
                    <?php foreach ($monthlyTrips as $month): ?>
                        <?php $barHeight = (int) max(4, round(((int) $month['value'] / $maxTripValue) * 100)); ?>
                        <div class="bar-column"><strong><?= (int) $month['value'] ?></strong><span class="bar-track"><i class="bar-fill bar-blue" style="height: <?= $barHeight ?>%"></i></span><small><?= e($month['label']) ?></small></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>
    </section>
<?php elseif ($role === 'requesting_user' && $bookingStatuses): ?>
    <section class="panel chart-card compact-chart">
        <div class="section-heading"><div><p class="eyebrow">MY REQUESTS</p><h2>Booking status summary</h2><p>Your requests grouped by their current workflow status.</p></div></div>
        <div class="status-chart-list">
            <?php foreach ($bookingStatuses as $status => $count): ?>
                <div class="status-chart-item"><span class="status-led led-<?= e($statusColors[$status] ?? 'grey') ?>"></span><span><?= e(ucwords(str_replace('_', ' ', $status))) ?></span><strong><?= (int) $count ?></strong></div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="panel recent-panel">
    <div class="section-heading">
        <div>
            <p class="eyebrow">LATEST ACTIVITY</p>
            <h2><?= e($recentHeading) ?></h2>
            <p>Latest records from the transport system.</p>
        </div>
        <a class="button button-secondary" href="index.php?page=<?= e($recentPage) ?>">
            View all <?= e($recentPageLabel) ?> <?= icon('arrow') ?>
        </a>
    </div>
    <?php if (!$recentBookings): ?>
        <p class="empty-state">There are no recent transport records.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table" data-enhanced-table>
                <thead><tr><th>Reference</th><th>Requester</th><th>Travel date</th><th>Destination</th><th>Current status</th></tr></thead>
                <tbody>
                    <?php foreach ($recentBookings as $booking): ?>
                        <tr data-searchable-row>
                            <td><span class="reference-number">TR-<?= str_pad((string) $booking['id'], 5, '0', STR_PAD_LEFT) ?></span></td>
                            <td><?= e($booking['full_name']) ?></td>
                            <td><?= icon('calendar', 'icon icon-inline') ?> <?= e(formatDateTime($booking['travel_start'])) ?></td>
                            <td><?= e($booking['destination']) ?></td>
                            <td><span class="status status-<?= e($booking['status']) ?>"><?= e(ucwords(str_replace('_', ' ', $booking['status']))) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
