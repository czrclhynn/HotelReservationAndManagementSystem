<?php showFlash($flash); $next = ($_GET['next'] ?? '') === 'booking'; ?>
<section class="panel auth-panel wide">
    <img class="account-photo" src="garden-reception.webp" alt="" width="1280" height="720">
    <h2>Create a guest account</h2>
    <form method="post" action="register.php<?= $next ? '?next=booking' : '' ?>" class="fields">
        <?php csrf(); if ($next): ?><input type="hidden" name="next" value="booking"><?php endif; ?>
        <fieldset><legend>1 · Guest details</legend>
            <?php registrationIdentityFields(); ?>
        </fieldset>
        <fieldset><legend>2 · Account password</legend>
            <?php passwordField('password', 'Password (12 or more characters)', true); ?>
            <?php passwordField('password_confirm', 'Confirm password', true); ?>
        </fieldset>
        <button type="submit">Create Account</button>
    </form>
    <div class="auth-alternatives">
        <a class="button-link auth-secondary" href="signin.php<?= $next ? '?next=booking' : '' ?>">Sign in to an existing account</a>
    </div>
</section>
