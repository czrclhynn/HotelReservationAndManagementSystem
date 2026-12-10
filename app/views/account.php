<?php showFlash($flash); ?>
<section class="panel auth-panel">
    <h2><?= h($user['full_name']) ?></h2>
    <p><?= $isAdmin ? 'Front desk administrator' : 'Guest account' ?></p>
    <form method="post" action="account.php">
        <?php csrf(); ?><input type="hidden" name="action" value="logout"><button type="submit" class="secondary">Sign Out</button>
    </form>
</section>
