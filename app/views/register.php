<?php showFlash($flash); $next = ($_GET['next'] ?? '') === 'booking'; ?>
<section class="panel auth-panel wide">
    <img class="account-photo" src="garden-reception.webp" alt="" width="1280" height="720">
    <h2>Create a guest account</h2>
    <form method="post" action="register.php<?= $next ? '?next=booking' : '' ?>" class="fields">
        <?php csrf(); if ($next): ?><input type="hidden" name="next" value="booking"><?php endif; ?>
        <fieldset><legend>1 · Guest details</legend>
            <?php authIdentityFields(true); ?>
        </fieldset>
        <fieldset><legend>2 · Account password</legend>
            <label>Password (12 or more characters)<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
            <label>Confirm password<input type="password" name="password_confirm" autocomplete="new-password" minlength="12" maxlength="72" required></label>
        </fieldset>
        <button type="submit">Create Account</button>
    </form>
    <div class="auth-alternatives">
        <a class="button-link auth-secondary" href="signin.php<?= $next ? '?next=booking' : '' ?>">Sign in to an existing account</a>
    </div>
</section>
