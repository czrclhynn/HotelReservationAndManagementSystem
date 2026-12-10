<?php showFlash($flash); $next = ($_GET['next'] ?? '') === 'booking'; ?>
<section class="panel auth-panel">
    <img class="account-photo" src="garden-reception.webp" alt="" width="1280" height="720">
    <h2>Guest sign-in</h2>
    <form method="post" action="signin.php<?= $next ? '?next=booking' : '' ?>" class="fields">
        <?php csrf(); if ($next): ?><input type="hidden" name="next" value="booking"><?php endif; ?>
        <label>Email<input type="email" name="email" autocomplete="username" maxlength="254" required></label>
        <?php passwordField('password', 'Password'); ?>
        <button type="submit">Sign In</button>
    </form>
    <div class="auth-alternatives">
        <a class="button-link auth-secondary" href="register.php<?= $next ? '?next=booking' : '' ?>">Sign up for a guest account</a>
        <a class="button-link auth-secondary" href="staff-login.php">Staff sign-in</a>
    </div>
</section>
