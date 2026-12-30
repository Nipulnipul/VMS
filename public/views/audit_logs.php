<?php
$logs = $pdo->query(
    'SELECT al.id, al.action, al.record_type, al.record_id, al.details,
            al.created_at, u.full_name AS actor_name
     FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC, al.id DESC LIMIT 200'
)->fetchAll();
?>
<section class="panel">
    <div class="section-heading">
        <div>
            <p class="eyebrow">SYSTEM ACTIVITY</p>
            <h2>Audit history</h2>
            <p>Latest recorded actions. Entries are shown read-only.</p>
        </div>
        <span class="chart-period">LATEST <?= count($logs) ?> ENTRIES</span>
    </div>
    <?php if (!$logs): ?>
        <p class="empty-state">No audit activity has been recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table" data-enhanced-table>
                <thead><tr><th>Date and time</th><th>Performed by</th><th>Action</th><th>Record</th><th>Details</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr data-searchable-row>
                            <td><?= e(formatDateTime($log['created_at'])) ?></td>
                            <td><?= e($log['actor_name'] ?: 'Account unavailable') ?></td>
                            <td><span class="audit-action"><?= e(ucwords(str_replace('_', ' ', $log['action']))) ?></span></td>
                            <td><?= e(ucwords(str_replace('_', ' ', $log['record_type']))) ?><?= $log['record_id'] ? ' #' . (int) $log['record_id'] : '' ?></td>
                            <td><?= e($log['details'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
