<?php showFlash($flash, true); ?>
<section class="panel" aria-labelledby="stay-title">
    <h2 id="stay-title">1. Check availability</h2>
    <form id="availability-form" method="get" action="booking.php" class="availability" data-submitting="Checking availability…">
        <input type="hidden" name="availability" value="1">
        <?php stayFields($booking, $proof !== null); ?>
        <button type="submit"><span class="button-label">Check availability</span> <span class="button-arrow" aria-hidden="true">&rarr;</span></button>
    </form>
    <?php if ($proof !== null): ?>
        <noscript><p><a href="<?= h(bookingUrl($booking)) ?>">Change arrival, departure, or party size</a></p></noscript>
    <?php endif; ?>
</section>

<section class="panel" aria-labelledby="select-title">
    <h2 id="select-title">2. Create reservation</h2>
    <?php if (!$checked || $proof === null): ?>
        <p class="empty">Check availability to see matching rooms.</p>
    <?php else: ?>
        <p id="availability-result" class="availability-result" role="status"><?= count($available) ?> matching room<?= count($available) === 1 ? '' : 's' ?>.</p>
        <p id="availability-stale" class="flash error" role="status" hidden>Stay details changed. Check availability again to choose a room.</p>
        <?php if (!$available): ?>
            <p class="empty" data-checked-result>No rooms match these dates and party size.</p>
        <?php elseif (!$user): ?>
            <p class="empty" data-checked-result><a href="account.php?next=booking">Sign in or create an account</a> to book a room.</p>
        <?php elseif ($isAdmin && !$guests): ?>
            <p class="empty" data-checked-result><a href="guests.php">Add a guest</a> before creating a reservation.</p>
        <?php else: ?>
            <?php $selections = $flash[2] ?? []; ?>
            <form id="reservation-form" method="post" action="booking.php" data-submitting="Creating reservation…">
                <?php csrf(); ?><input type="hidden" name="action" value="book">
                <input type="hidden" name="availability_proof" value="<?= h($proof) ?>">
                <?php foreach ($booking as $key => $value): ?>
                    <input type="hidden" name="<?= h($key) ?>" value="<?= h($value) ?>">
                <?php endforeach; ?>
                <fieldset class="fields booking-selection" aria-labelledby="select-title">
                    <label>Room<select name="room_id" required>
                        <option value="">Select room</option>
                        <?php foreach ($available as $room): ?>
                            <option value="<?= h($room['id']) ?>"<?= h($selections['room_id'] ?? '') === h($room['id']) ? ' selected' : '' ?>><?= h($room['room_number']) ?> · <?= h($room['room_type']) ?> (max <?= h($room['capacity']) ?>, <?= h(peso($room['nightly_rate'])) ?>)</option>
                        <?php endforeach; ?>
                    </select></label>
                    <?php if ($isAdmin): ?>
                    <label>Guest<select name="guest_id" required>
                        <option value="">Select guest</option>
                        <?php foreach ($guests as $guest): ?>
                            <option value="<?= h($guest['id']) ?>"<?= h($selections['guest_id'] ?? '') === h($guest['id']) ? ' selected' : '' ?>><?= h($guest['full_name']) ?> (<?= h($guest['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select></label>
                    <?php endif; ?>
                    <button type="submit"><span class="button-label">Create reservation</span></button>
                </fieldset>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
