<?php showFlash($flash); ?>
<section class="panel auth-panel">
    <img class="account-photo" src="garden-reception.webp" alt="" width="1280" height="720">
    <h2>Front desk sign-in</h2>
    <form method="post" action="staff-login.php" class="fields">
        <?php csrf(); ?>
        <label>Email<input type="email" name="email" autocomplete="username" maxlength="254" required></label>
        <?php passwordField('password', 'Password'); ?>
        <button type="submit">Sign In to Desk</button>
    </form>
    <p class="hint">Staff accounts are issued by the hotel administrator.</p>
    <div class="auth-alternatives">
        <a class="button-link auth-secondary" href="signin.php">Guest sign-in</a>
    </div>
</section>
