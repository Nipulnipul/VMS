<section class="panel form-panel guest-panel login-panel">
    <p class="eyebrow">Vehicle transport system</p>
    <h1>Sign in</h1>
    <p class="muted">Use your account to manage transport requests and trips.</p>
    <form method="post" action="index.php?page=login" class="form-grid single-column">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <label>Username <input name="username" maxlength="60" autocomplete="username" required autofocus></label>
        <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
        <div class="form-actions"><button class="button" type="submit">Sign in</button></div>
    </form>
    <?php if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0): ?>
        <p class="setup-link"><a href="index.php?page=setup">Create the first administrator</a></p>
    <?php endif; ?>
</section>
