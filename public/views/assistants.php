<?php
$assistants = $pdo->query('SELECT * FROM transport_assistants ORDER BY full_name')->fetchAll();
?>
<div class="two-column-layout">
    <section class="panel form-panel">
        <h2>Add Transport Assistant</h2><p class="muted">Assistant login accounts can be linked from User accounts.</p>
        <form method="post" action="index.php?page=assistants" class="form-grid single-column">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <label>Full name <input name="full_name" maxlength="120" required></label>
            <label>Service number <input name="service_number" maxlength="40" required></label>
            <label>Contact number <input name="contact_number" maxlength="40"></label>
            <div class="form-actions"><button class="button" type="submit">Add assistant</button></div>
        </form>
    </section>
    <section class="panel">
        <div class="section-heading"><div><h2>Transport Assistants</h2><p><?= count($assistants) ?> registered assistants</p></div></div>
        <?php if (!$assistants): ?><p class="empty-state">No Transport Assistants have been added.</p><?php else: ?>
            <div class="table-wrap"><table class="data-table" data-enhanced-table><thead><tr><th>Name</th><th>Service number</th><th>Contact</th><th>Status</th><th>Update</th></tr></thead><tbody>
            <?php foreach ($assistants as $assistant): ?>
                <tr data-searchable-row>
                    <td><?= e($assistant['full_name']) ?></td>
                    <td><?= e($assistant['service_number']) ?></td>
                    <td><?= e($assistant['contact_number'] ?: '—') ?></td>
                    <td><span class="status"><?= e(ucfirst($assistant['status'])) ?></span></td>
                    <td>
                        <form method="post" action="index.php?page=assistants" class="status-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="assistant_id" value="<?= (int) $assistant['id'] ?>">
                            <select name="status" aria-label="Status for <?= e($assistant['full_name']) ?>">
                                <?php foreach (['available', 'unavailable', 'inactive'] as $status): ?>
                                    <option value="<?= e($status) ?>" <?= $assistant['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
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
