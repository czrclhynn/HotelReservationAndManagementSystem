<?php showFlash($flash, true); ?>
<?php if ($isAdmin): ?>
    <?php $bookingBase = './'; $desk = true; require __DIR__ . '/booking-flow.php'; ?>
    <section class="panel">
        <h2>Active reservations <span class="count num"><?= count($active) ?></span></h2>
        <?php require __DIR__ . '/reservation-table.php'; ?>
    </section>
<?php else: ?>
    <section class="panel">
        <h2>Check availability</h2>
        <form method="get" action="booking.php" class="fields inline-fields">
            <input type="hidden" name="availability" value="1">
            <?php stayFields(bookingValues($_GET, true), false); ?>
            <button type="submit" class="secondary">Search Availability</button>
        </form>
    </section>
    <section class="panel">
        <h2>Room types · free now</h2>
        <div class="table-frame"><table>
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
