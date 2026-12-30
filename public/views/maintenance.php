<?php
$vehicles = $pdo->query('SELECT id, registration_number FROM vehicles ORDER BY registration_number')->fetchAll();
$records = $pdo->query(
    'SELECT m.*, v.registration_number FROM maintenance_records m
     JOIN vehicles v ON v.id = m.vehicle_id ORDER BY m.maintenance_date DESC, m.id DESC LIMIT 100'
)->fetchAll();
?>
<div class="two-column-layout">
    <section class="panel form-panel">
        <h2>Record maintenance</h2><p class="muted">Add completed maintenance and the next due date or mileage.</p>
        <?php if (!$vehicles): ?><p class="empty-state">Add a vehicle before recording maintenance.</p><?php else: ?>
            <form method="post" action="index.php?page=maintenance" class="form-grid single-column">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <label>Vehicle <select name="vehicle_id" required><?php foreach ($vehicles as $vehicle): ?><option value="<?= (int) $vehicle['id'] ?>"><?= e($vehicle['registration_number']) ?></option><?php endforeach; ?></select></label>
                <label>Maintenance date <input type="date" name="maintenance_date" required></label>
                <label>Maintenance type <input name="maintenance_type" maxlength="100" placeholder="Service, repair, inspection..." required></label>
                <label>Mileage at maintenance <input type="number" name="mileage" min="0" step="0.1" required></label>
                <label>Description <textarea name="description" rows="3" maxlength="2000"></textarea></label>
                <label>Next due date <input type="date" name="next_due_date"></label>
                <label>Next due mileage <input type="number" name="next_due_mileage" min="0" step="0.1"></label>
                <div class="form-actions"><button class="button" type="submit">Save maintenance</button></div>
            </form>
        <?php endif; ?>
    </section>
    <section class="panel">
        <div class="section-heading"><div><h2>Maintenance history</h2><p>Latest vehicle maintenance records.</p></div></div>
        <?php if (!$records): ?><p class="empty-state">No maintenance has been recorded.</p><?php else: ?>
            <div class="table-wrap"><table class="data-table" data-enhanced-table><thead><tr><th>Vehicle</th><th>Date / type</th><th>Mileage</th><th>Next due</th></tr></thead><tbody>
            <?php foreach ($records as $record): ?>
                <tr data-searchable-row><td><?= e($record['registration_number']) ?></td><td><?= e($record['maintenance_date']) ?><br><span class="muted"><?= e($record['maintenance_type']) ?></span></td><td><?= e($record['mileage']) ?></td><td><?= e($record['next_due_date'] ?: '—') ?><br><span class="muted"><?= e($record['next_due_mileage'] ?: '') ?></span></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
</div>
