<figure class="room-photo">
    <img src="<?= h(roomPhoto($room['room_type'])) ?>" alt="" width="960" height="640" loading="lazy" decoding="async">
    <figcaption>Illustrative photo</figcaption>
</figure>
<div class="room-card-body">
    <h3><?= h(roomPackage($room['room_type'])) ?></h3>
    <p class="room-number">Room <?= h($room['room_number']) ?></p>
    <div class="room-facts">
        <span>Up to <?= h($room['capacity']) ?> guest<?= (int) $room['capacity'] === 1 ? '' : 's' ?></span>
        <span><strong><?= h(peso($room['nightly_rate'])) ?></strong> / night</span>
    </div>
    <?php if ($editable): ?>
        <details class="room-details">
            <summary>Room details</summary>
            <form method="post" action="<?= h(roomDirectoryUrl($roomSearch)) ?>" class="fields">
                <?php csrf(); ?><input type="hidden" name="action" value="room">
                <input type="hidden" name="id" value="<?= h($room['id']) ?>">
                <?php roomFields($room); ?>
                <button type="submit" class="secondary">Save room</button>
            </form>
        </details>
    <?php endif; ?>
</div>
