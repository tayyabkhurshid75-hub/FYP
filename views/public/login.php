<?php
declare(strict_types=1);

function render_public_login(?array $u = null): void
{
    render_header('Sign in');
    ?>
    <div class="card form-card">
        <h1>Sign in</h1>
        <p class="muted">
            Use a seeded account or an account created by the PG Coordinator.
        </p>

        <form method="post" data-disable>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="login">

            <div class="field">
                <label>Email</label>
                <input type="email" name="email" required value="<?= old('email') ?>">
            </div>

            <div class="field">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>

            <button class="btn" type="submit">Sign in</button>
        </form>

        <hr>
        <p class="small"><b>Demo password:</b> password</p>
    </div>
    <?php
    render_footer();
}
