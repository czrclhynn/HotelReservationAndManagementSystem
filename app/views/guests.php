<?php showFlash($flash); ?>
<section class="panel" aria-labelledby="add-guest-title">
    <h2 id="add-guest-title">Add guest</h2>
    <form method="post" action="guests.php" class="fields">
        <?php csrf(); ?><input type="hidden" name="action" value="guest">
        <?php guestFields(); ?><button type="submit">Add guest</button>
    </form>
</section>
<section class="panel" aria-labelledby="guest-directory-title">
    <h2 id="guest-directory-title">Guest directory</h2>
    <?php if ($guests): ?>
        <ul class="records">
            <?php foreach ($guests as $guest): ?>
                <li><details>
                    <summary><?= h($guest['full_name']) ?><small><?= h($guest['email']) ?></small></summary>
                    <form method="post" action="guests.php" class="fields">
                        <?php csrf(); ?><input type="hidden" name="action" value="guest">
                        <input type="hidden" name="id" value="<?= h($guest['id']) ?>">
                        <?php guestFields($guest); ?><button type="submit" class="secondary">Save guest</button>
                    </form>
                </details></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="empty">No guests have been added yet.</p>
    <?php endif; ?>
</section>
