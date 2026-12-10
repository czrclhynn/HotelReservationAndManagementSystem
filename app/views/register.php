<?php showFlash($flash); $next = ($_GET['next'] ?? '') === 'booking'; ?>
<section class="panel auth-panel wide">
    <h2>Create a guest account</h2>
    <form method="post" action="register.php<?= $next ? '?next=booking' : '' ?>" class="fields">
        <?php csrf(); if ($next): ?><input type="hidden" name="next" value="booking"><?php endif; ?>
        <fieldset><legend>1 · Guest details</legend>
            <?php guestFields(); ?>
        </fieldset>
        <fieldset><legend>2 · Account password</legend>
            <label>Password (12 or more characters)<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
            <label>Confirm password<input type="password" name="password_confirm" autocomplete="new-password" minlength="12" maxlength="72" required></label>
        </fieldset>
        <button type="submit">Create Account</button>
    </form>
    <p class="hint">Already registered? <a href="signin.php<?= $next ? '?next=booking' : '' ?>">Sign in</a>.</p>
</section>
