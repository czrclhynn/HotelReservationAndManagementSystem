<?php showFlash($flash); ?>
<?php if ($isAdmin && $editRoom): ?>
<section class="panel">
    <h2>Edit room <span class="num"><?= h($editRoom['room_number']) ?></span></h2>
    <form method="post" action="<?= h(roomDirectoryUrl($roomSearch)) ?>" class="fields inline-fields">
        <?php csrf(); ?><input type="hidden" name="action" value="room"><input type="hidden" name="id" value="<?= h($editRoom['id']) ?>">
        <?php roomFields($types, $editRoom); ?>
        <button type="submit">Save Room</button> <a class="text-link" href="rooms.php">Cancel</a>
    </form>
</section>
<?php endif; ?>
<section class="panel">
    <form method="get" action="rooms.php" class="fields inline-fields filters" role="search">
        <label>Room no. or type<input type="search" name="q" maxlength="80" value="<?= h($roomSearch) ?>" placeholder="e.g. 205"></label>
        <label>Type<select name="type"><option value="">All types</option>
            <?php foreach ($types as $type): ?><option value="<?= h($type['id']) ?>"<?= $filter['type'] === (string) $type['id'] ? ' selected' : '' ?>><?= h($type['name']) ?></option><?php endforeach; ?>
        </select></label>
        <label>Floor<select name="floor"><option value="">All</option>
            <?php foreach ($floors as $floor): ?><option value="<?= h($floor) ?>"<?= $filter['floor'] === (string) $floor ? ' selected' : '' ?>><?= h($floor) ?></option><?php endforeach; ?>
        </select></label>
        <label>Status<select name="status"><option value="">All</option>
            <?php foreach (['available' => 'Available', 'occupied' => 'Occupied', 'maintenance' => 'Maintenance'] as $value => $label): ?><option value="<?= h($value) ?>"<?= $filter['status'] === $value ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
        </select></label>
        <button type="submit" class="secondary">Apply Filters</button>
        <?php if ($roomSearch !== '' || array_filter($filter)): ?><a class="text-link" href="rooms.php">Clear</a><?php endif; ?>
    </form>
    <p class="room-search-result num"><?= h($pager['total']) ?> <?= $pager['total'] === 1 ? 'room' : 'rooms' ?> found<?= $roomSearch !== '' ? ' for “' . h($roomSearch) . '”' : '' ?>.</p>
    <div class="table-frame" tabindex="0" role="region" aria-label="Room inventory"><table>
        <thead><tr><th scope="col">Sample photo</th><th scope="col">Room</th><th scope="col">Type</th><th scope="col" class="r">Floor</th><th scope="col" class="r">Max guests</th><th scope="col" class="r">Rate / night (PHP)</th><th scope="col">Status</th><?php if ($isAdmin): ?><th scope="col"><span class="visually-hidden">Action</span></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($rooms as $room): ?>
            <tr>
                <td><img class="thumb" src="<?= h(roomPhoto($room['room_type'])) ?>" alt="" width="96" height="64" loading="lazy" decoding="async"></td>
                <td class="num"><?= h($room['room_number']) ?></td><td><?= h(roomPackage($room['room_type'])) ?></td>
                <td class="num r"><?= h($room['floor'] ?? '—') ?></td><td class="num r"><?= h($room['capacity']) ?></td>
                <td class="num r"><?= h(number_format((float) $room['nightly_rate'], 2)) ?></td><td><?= pill($room['room_status']) ?></td>
                <?php if ($isAdmin): ?><td><a class="button-link secondary small" href="<?= h('rooms.php?' . http_build_query(['edit' => $room['id']])) ?>">Edit</a></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rooms): ?><tr><td colspan="<?= $isAdmin ? 8 : 7 ?>" class="empty-cell">No rooms match these filters.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php pager($pager); ?>
</section>
<?php if ($isAdmin): ?>
<div class="two-col">
<section class="panel">
    <h2>Add room</h2>
    <form method="post" action="<?= h(roomDirectoryUrl($roomSearch)) ?>" class="fields">
        <?php csrf(); ?><input type="hidden" name="action" value="room">
        <?php roomFields($types); ?><button type="submit">Add Room</button>
    </form>
</section>
<section class="panel">
    <h2>Room types</h2>
    <div class="table-frame" tabindex="0" role="region" aria-label="Room types"><table>
        <thead><tr><th scope="col">Type</th><th scope="col" class="r">Max</th><th scope="col" class="r">Rate</th><th scope="col"><span class="visually-hidden">Edit</span></th></tr></thead>
        <tbody>
        <?php foreach ($types as $type): ?>
            <tr><td><?= h($type['name']) ?></td><td class="num r"><?= h($type['capacity']) ?></td><td class="num r"><?= h(number_format((float) $type['nightly_rate'], 2)) ?></td>
            <td><details><summary>Edit</summary>
                <form method="post" action="<?= h(roomDirectoryUrl($roomSearch)) ?>" class="fields">
                    <?php csrf(); ?><input type="hidden" name="action" value="room_type"><input type="hidden" name="id" value="<?= h($type['id']) ?>">
                    <?php roomTypeFields($type); ?><button class="secondary" type="submit">Save Room Type</button>
                </form></details></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <details class="add-type"><summary>Add room type</summary>
        <form method="post" action="<?= h(roomDirectoryUrl($roomSearch)) ?>" class="fields">
            <?php csrf(); ?><input type="hidden" name="action" value="room_type"><?php roomTypeFields(); ?><button type="submit">Add Room Type</button>
        </form>
    </details>
</section>
</div>
<?php endif; ?>
