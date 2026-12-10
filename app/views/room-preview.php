<figure class="room-photo">
    <img src="<?= h(roomPhoto($room['room_type'])) ?>" alt="" width="960" height="640" loading="lazy" decoding="async">
    <figcaption>Illustrative photo</figcaption>
</figure>
<div class="room-card-body">
    <h3><?= h(roomPackage($room['room_type'])) ?></h3>
    <div class="room-facts">
        <span>Up to <?= h($room['capacity']) ?> <?= (int) $room['capacity'] === 1 ? 'guest' : 'guests' ?></span>
        <span><strong><?= h(peso($room['nightly_rate'])) ?></strong> / night</span>
    </div>
</div>
