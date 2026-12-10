<?php showFlash($flash); ?>
<section class="panel auth-panel">
    <h2>Front desk sign-in</h2>
    <form method="post" action="staff-login.php" class="fields">
        <?php csrf(); ?>
        <label>Staff email<input type="email" name="email" autocomplete="username" required maxlength="254"></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button type="submit">Sign In to Desk</button>
    </form>
    <p class="hint">Authorized staff only. Staff accounts are issued by the administrator. Not staff? <a href="signin.php">Guest sign-in</a>.</p>
</section>
