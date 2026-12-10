<?php showFlash($flash); $fromBooking = ($_GET['next'] ?? '') === 'booking'; ?>
<?php if ($user): ?>
    <section class="panel">
        <h2><?= h($user['full_name']) ?></h2>
        <p><?= $isAdmin ? 'Front desk administrator' : 'Guest account' ?></p>
        <form method="post" action="account.php">
            <?php csrf(); ?><button name="action" value="logout">Sign out</button>
        </form>
    </section>
<?php else: ?>
    <div class="account-grid">
        <section class="panel">
            <img class="account-photo" src="garden-reception.webp" alt="" width="1280" height="720">
            <h2>Sign in</h2>
            <form method="post" action="<?= $fromBooking ? 'account.php?next=booking' : 'account.php' ?>" class="fields account-fields">
                <?php csrf(); ?><input type="hidden" name="action" value="login">
                <label>Email<input type="email" name="email" autocomplete="username" required maxlength="254"></label>
                <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
                <?php if ($fromBooking): ?><input type="hidden" name="next" value="booking"><?php endif; ?>
                <button>Sign in</button>
            </form>
        </section>
        <section class="panel">
            <h2>Create a guest account</h2>
            <form method="post" action="<?= $fromBooking ? 'account.php?next=booking' : 'account.php' ?>" class="fields account-fields">
                <?php csrf(); ?><input type="hidden" name="action" value="register">
                <?php guestFields(); ?>
                <label>Password<input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
                <?php if ($fromBooking): ?><input type="hidden" name="next" value="booking"><?php endif; ?>
                <button>Create account</button>
            </form>
        </section>
    </div>
<?php endif; ?>
