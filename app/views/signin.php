<?php showFlash($flash); $next = ($_GET['next'] ?? '') === 'booking'; ?>
<section class="panel auth-panel">
    <h2>Guest sign-in</h2>
    <form method="post" action="signin.php<?= $next ? '?next=booking' : '' ?>" class="fields">
        <?php csrf(); if ($next): ?><input type="hidden" name="next" value="booking"><?php endif; ?>
        <label>Email<input type="email" name="email" autocomplete="username" required maxlength="254"></label>
        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
        <button type="submit">Sign In</button>
    </form>
    <p class="hint">No account? <a href="register.php<?= $next ? '?next=booking' : '' ?>">Create a guest account</a>. Hotel staff: <a href="staff-login.php">Staff sign-in</a>.</p>
</section>
