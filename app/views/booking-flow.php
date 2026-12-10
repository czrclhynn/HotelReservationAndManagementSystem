<?php
// Expects: $booking, $checked, $proof, $available, $guests, $flash, $user, $isAdmin, $bookingBase ('./' or 'booking.php'), $desk (bool)
$nights = $proof !== null ? max(1, (int) round((strtotime($booking['departure']) - strtotime($booking['arrival'])) / 86400)) : 0;
$selections = $flash[2] ?? [];
?>
<section class="panel" aria-labelledby="stay-title">
    <h2 id="stay-title">1. Check availability</h2>
    <form id="availability-form" method="get" action="<?= h($bookingBase) ?>" class="availability" data-submitting="Searching…">
        <input type="hidden" name="availability" value="1">
        <?php stayFields($booking, $proof !== null); ?>
        <button type="submit"><span class="button-label">Search Availability</span> <span class="button-arrow" aria-hidden="true">&rarr;</span></button>
    </form>
</section>

<?php if ($checked && $proof !== null): ?>
<form id="reservation-form" method="post" action="booking.php" class="stack" data-submitting="Confirming…">
    <?php csrf(); ?><input type="hidden" name="action" value="book">
    <?php if ($desk): ?><input type="hidden" name="return" value="desk"><?php endif; ?>
    <input type="hidden" name="availability_proof" value="<?= h($proof) ?>">
    <?php foreach ($booking as $key => $value): ?><input type="hidden" name="<?= h($key) ?>" value="<?= h($value) ?>"><?php endforeach; ?>
    <section class="panel">
        <h2>2. Select a room <span class="count num"><?= count($available) ?> found · <?= h($nights) ?> night<?= $nights === 1 ? '' : 's' ?></span></h2>
        <p id="availability-stale" class="flash error" role="status" hidden>Stay details changed. Search again to choose a room.</p>
        <?php if (!$available): ?>
            <p class="empty" data-checked-result>No rooms match these dates and party size.</p>
        <?php elseif ($isAdmin && !$guests): ?>
            <p class="empty" data-checked-result><a href="guests.php">Add a guest</a> before creating a reservation.</p>
        <?php else: ?>
            <div class="table-frame" data-checked-result><table>
                <thead><tr><th scope="col"><span class="visually-hidden">Select</span></th><th scope="col">Room</th><th scope="col">Type</th><th scope="col" class="r">Max guests</th><th scope="col" class="r">Rate / night</th><th scope="col" class="r">Est. total</th></tr></thead>
                <tbody>
                <?php foreach ($available as $room): ?>
                    <tr>
                        <td><input type="radio" name="room_id" value="<?= h($room['id']) ?>" id="room-<?= h($room['id']) ?>" required<?= h($selections['room_id'] ?? '') === h($room['id']) ? ' checked' : '' ?> aria-label="Select room <?= h($room['room_number']) ?>"></td>
                        <td class="num"><label for="room-<?= h($room['id']) ?>"><?= h($room['room_number']) ?></label></td>
                        <td><?= h($room['room_type']) ?></td>
                        <td class="num r"><?= h($room['capacity']) ?></td>
                        <td class="num r"><?= h(number_format((float) $room['nightly_rate'], 2)) ?></td>
                        <td class="num r"><?= h(number_format((float) $room['nightly_rate'] * $nights, 2)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
    <?php if ($available && !($isAdmin && !$guests)): ?>
    <section class="panel" data-checked-result>
        <h2>3. Confirm booking</h2>
        <div class="fields inline-fields">
            <?php if ($isAdmin): ?>
                <label>Find guest<input type="search" id="guest-filter" placeholder="Name or email" autocomplete="off"></label>
                <label>Guest<select name="guest_id" id="guest-select" required>
                    <option value="">Select guest</option>
                    <?php foreach ($guests as $guest): ?>
                        <option value="<?= h($guest['id']) ?>"<?= h($selections['guest_id'] ?? '') === h($guest['id']) ? ' selected' : '' ?>><?= h($guest['full_name']) ?> (<?= h($guest['email']) ?>)</option>
                    <?php endforeach; ?>
                </select></label>
            <?php else: ?>
                <p class="note">Booking as <strong><?= h($user['full_name']) ?></strong></p>
            <?php endif; ?>
            <button type="submit"><span class="button-label">Confirm Booking</span></button>
        </div>
        <?php if ($isAdmin): ?><p class="hint">Guest not listed? <a href="guests.php">Add a guest</a>.</p><?php endif; ?>
    </section>
    <?php endif; ?>
</form>
<?php elseif (!$checked): ?>
<section class="panel"><h2>2. Select a room</h2><p class="empty">Search availability to see matching rooms.</p></section>
<?php endif; ?>
