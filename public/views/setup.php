<section class="panel form-panel guest-panel">
    <p class="eyebrow">One-time setup</p>
    <h1>Create the first administrator</h1>
    <p class="muted">This setup page becomes unavailable after the first user account is saved.</p>
    <form method="post" action="index.php?page=setup" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <label class="full-width">Full name <input name="full_name" maxlength="120" autocomplete="name" required></label>
        <label class="full-width">Username <input name="username" maxlength="60" autocomplete="username" required></label>
        <label class="full-width">Password <input type="password" name="password" minlength="10" autocomplete="new-password" required></label>
        <div class="form-actions full-width"><button class="button" type="submit">Create administrator</button></div>
    </form>
</section>
