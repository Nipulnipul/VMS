<?php
$assistants = $pdo->query(
    'SELECT ta.id, ta.full_name, ta.service_number FROM transport_assistants ta
     LEFT JOIN users u ON u.assistant_id = ta.id WHERE u.id IS NULL AND ta.status = \'available\'
     ORDER BY ta.full_name'
)->fetchAll();
$users = $pdo->query(
    'SELECT u.id, u.full_name, u.username, u.role, u.is_active, ta.full_name AS assistant_name
     FROM users u LEFT JOIN transport_assistants ta ON ta.id = u.assistant_id
     ORDER BY u.full_name'
)->fetchAll();
?>
<div class="two-column-layout">
    <section class="panel form-panel">
        <h2>Create user account</h2><p class="muted">Passwords are stored as secure hashes.</p>
        <form method="post" action="index.php?page=users" class="form-grid single-column">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <label>Full name <input name="full_name" maxlength="120" required></label>
            <label>Username <input name="username" maxlength="60" required></label>
            <label>Temporary password <input type="password" name="password" minlength="10" required></label>
            <label>Role <select name="role" id="user-role" required><option value="requesting_user">Requesting User</option><option value="transport_officer">Transport Officer</option><option value="transport_assistant">Transport Assistant</option></select></label>
            <label id="assistant-select-label">Link to assistant record <select name="assistant_id"><option value="">Select an assistant</option><?php foreach ($assistants as $assistant): ?><option value="<?= (int) $assistant['id'] ?>"><?= e($assistant['full_name']) ?> · <?= e($assistant['service_number']) ?></option><?php endforeach; ?></select></label>
            <div class="form-actions"><button class="button" type="submit">Create account</button></div>
        </form>
    </section>
    <section class="panel">
        <div class="section-heading"><div><h2>System users</h2><p><?= count($users) ?> accounts</p></div></div>
        <div class="table-wrap"><table class="data-table" data-enhanced-table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Assistant</th><th>State</th><th>Action</th></tr></thead><tbody>
        <?php foreach ($users as $user): ?>
            <tr data-searchable-row>
                <td><?= e($user['full_name']) ?></td>
                <td><?= e($user['username']) ?></td>
                <td><?= e(ucwords(str_replace('_', ' ', $user['role']))) ?></td>
                <td><?= e($user['assistant_name'] ?: '—') ?></td>
                <td><?= $user['is_active'] ? 'Active' : 'Inactive' ?></td>
                <td>
                    <?php if ((int) $user['id'] !== (int) currentUser()['id']): ?>
                        <form method="post" action="index.php?page=users" class="status-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="set_active">
                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                            <input type="hidden" name="is_active" value="<?= $user['is_active'] ? 0 : 1 ?>">
                            <button class="text-button" type="submit"><?= $user['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                    <?php else: ?>
                        <span class="muted">Current account</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>
</div>
