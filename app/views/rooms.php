<?php showFlash($flash); ?>
<?php if ($isAdmin): ?>
<section class="panel" aria-labelledby="add-room-title">
    <h2 id="add-room-title">Add room</h2>
    <form method="post" action="<?= h(roomDirectoryUrl($roomSearch)) ?>" class="fields">
        <?php csrf(); ?><input type="hidden" name="action" value="room">
        <?php roomFields($types); ?><button type="submit">Add room</button>
    </form>
</section>
<section class="panel" aria-labelledby="room-types-title">
    <h2 id="room-types-title">Room types</h2>
    <form method="post" action="<?= h(roomDirectoryUrl($roomSearch)) ?>" class="fields">
        <?php csrf(); ?><input type="hidden" name="action" value="room_type">
        <?php roomTypeFields(); ?><button type="submit">Add room type</button>
    </form>
    <ul class="records">
        <?php foreach ($types as $type): ?>
            <li><details><summary><?= h($type['name']) ?></summary>
                <form method="post" action="<?= h(roomDirectoryUrl($roomSearch)) ?>" class="fields">
                    <?php csrf(); ?><input type="hidden" name="action" value="room_type">
                    <input type="hidden" name="id" value="<?= h($type['id']) ?>">
                    <?php roomTypeFields($type); ?><button class="secondary" type="submit">Save room type</button>
                </form>
            </details></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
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
                    <?php $editable = $isAdmin; require __DIR__ . '/room-card.php'; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php elseif ($roomSearch === ''): ?>
        <p class="empty">No rooms have been added yet.</p>
    <?php endif; ?>
</section>
