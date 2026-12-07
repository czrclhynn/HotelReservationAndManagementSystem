<?php showFlash($flash); ?>
<section class="panel" aria-labelledby="add-room-title">
    <h2 id="add-room-title">Add room</h2>
    <form method="post" action="<?= h(roomDirectoryUrl($roomSearch)) ?>" class="fields">
        <?php csrf(); ?><input type="hidden" name="action" value="room">
        <?php roomFields(); ?><button type="submit">Add room</button>
    </form>
</section>
<section class="panel room-gallery" aria-labelledby="room-list-title">
    <div class="section-heading">
        <h2 id="room-list-title">Room directory</h2>
        <?php if ($roomSearch !== ''): ?>
            <a class="text-link" href="rooms.php">Clear search</a>
        <?php endif; ?>
    </div>
    <?php if ($roomSearch !== ''): ?>
        <p class="room-search-result"><?= count($rooms) ?> <?= count($rooms) === 1 ? 'room' : 'rooms' ?> found for “<?= h($roomSearch) ?>”.</p>
    <?php endif; ?>
    <?php if ($rooms): ?>
        <div class="room-grid">
            <?php foreach ($rooms as $room): ?>
                <article class="room-card">
                    <?php $editable = true; require __DIR__ . '/room-card.php'; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php elseif ($roomSearch === ''): ?>
        <p class="empty">No rooms have been added yet.</p>
    <?php endif; ?>
</section>
