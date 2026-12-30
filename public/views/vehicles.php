<?php
$vehicles = $pdo->query('SELECT * FROM vehicles ORDER BY registration_number')->fetchAll();
?>
<div class="two-column-layout">
    <section class="panel form-panel">
        <h2>Add vehicle</h2><p class="muted">Add a vehicle to the managed fleet.</p>
        <form method="post" action="index.php?page=vehicles" class="form-grid single-column">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <label>Registration number <input name="registration_number" maxlength="30" required></label>
            <label>Vehicle type <input name="vehicle_type" maxlength="80" placeholder="Van, car, bus..." required></label>
            <label>Model <input name="model" maxlength="100"></label>
            <label>Current mileage <input type="number" name="current_mileage" min="0" step="0.1" value="0" required></label>
            <div class="form-actions"><button class="button" type="submit">Add vehicle</button></div>
        </form>
    </section>
    <section class="panel">
        <div class="section-heading"><div><h2>Vehicle list</h2><p><?= count($vehicles) ?> registered vehicles</p></div></div>
        <?php if (!$vehicles): ?><p class="empty-state">No vehicles have been added.</p><?php else: ?>
            <div class="table-wrap"><table class="data-table" data-enhanced-table><thead><tr><th>Registration</th><th>Type / model</th><th>Mileage</th><th>Status</th><th>Update</th></tr></thead><tbody>
            <?php foreach ($vehicles as $vehicle): ?>
                <tr data-searchable-row>
                    <td><?= e($vehicle['registration_number']) ?></td>
                    <td><?= e($vehicle['vehicle_type']) ?><br><span class="muted"><?= e($vehicle['model'] ?: '—') ?></span></td>
                    <td><?= e(number_format((float) $vehicle['current_mileage'], 1)) ?></td>
                    <td><span class="status"><?= e(ucfirst($vehicle['status'])) ?></span></td>
                    <td>
                        <form method="post" action="index.php?page=vehicles" class="status-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="vehicle_id" value="<?= (int) $vehicle['id'] ?>">
                            <select name="status" aria-label="Status for <?= e($vehicle['registration_number']) ?>">
                                <?php foreach (['available', 'unavailable', 'maintenance', 'retired'] as $status): ?>
                                    <option value="<?= e($status) ?>" <?= $vehicle['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="text-button" type="submit">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </section>
</div>
