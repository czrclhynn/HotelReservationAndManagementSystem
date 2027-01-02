<?php showFlash($flash, true); ?>
<?php if ($isAdmin): ?>
    <?php $bookingBase = './'; $desk = true; require __DIR__ . '/booking-flow.php'; ?>
    <section class="panel" id="desk-reservations">
        <h2>Active reservations <span class="count num"><?= count($active) ?></span></h2>
        <?php require __DIR__ . '/reservation-table.php'; ?>
    </section>
<?php else: ?>
    <section class="panel home-availability" aria-labelledby="home-stay-title">
        <h2 id="home-stay-title">Check availability</h2>
        <form method="get" action="booking.php" class="availability">
            <input type="hidden" name="availability" value="1">
            <?php stayFields(bookingValues($_GET, true), false); ?>
            <button type="submit"><span class="button-label">Search Availability</span></button>
        </form>
    </section>
    <section class="panel room-gallery" aria-labelledby="room-preview-title">
        <div class="section-heading">
            <h2 id="room-preview-title">Room preview</h2>
            <a class="text-link" href="rooms.php">View all rooms</a>
        </div>
        <div class="room-grid">
            <?php foreach ($preview as $room): ?>
                <article class="room-card"><?php require __DIR__ . '/room-preview.php'; ?></article>
            <?php endforeach; ?>
        </div>
        <?php if (!$preview): ?><p class="empty">No rooms have been added yet.</p><?php endif; ?>
    </section>
    <section class="panel">
        <h2>Room types &amp; availability</h2>
        <div class="table-frame" tabindex="0" role="region" aria-label="Room types and availability"><table>
            <thead><tr><th scope="col">Type</th><th scope="col" class="r">Rooms</th><th scope="col" class="r">Free</th><th scope="col" class="r">Max guests</th><th scope="col" class="r">Rate / night (PHP)</th><th scope="col"><span class="visually-hidden">Action</span></th></tr></thead>
            <tbody>
            <?php foreach ($roomTypes as $type): ?>
                <tr><td><?= h($type['room_type']) ?></td><td class="num r"><?= h($type['total']) ?></td><td class="num r"><?= h($type['free']) ?></td><td class="num r"><?= h($type['capacity']) ?></td><td class="num r"><?= h(number_format((float) $type['nightly_rate'], 2)) ?></td><td><a class="button-link small" href="booking.php">Book</a></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
    <?php if ($user): ?>
    <section class="panel">
        <h2>Your upcoming stays</h2>
        <?php $isGuestView = true; require __DIR__ . '/reservation-table.php'; ?>
    </section>
    <?php endif; ?>
<?php endif; ?>
