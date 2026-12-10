<?php showFlash($flash); $rows = $reservations; ?>
<section class="panel">
    <?php if ($isAdmin): ?>
    <form method="get" action="reservations.php" class="fields inline-fields filters">
        <label>Status<select name="status"><option value="">All</option>
            <?php foreach (STATUS_LABELS as $value => $label): ?><option value="<?= h($value) ?>"<?= $statusFilter === $value ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
        </select></label>
        <label>Guest, room, or reference<input type="search" name="q" maxlength="80" value="<?= h($reservationSearch) ?>" placeholder="Name, room, or R-0001"></label>
        <button type="submit" class="secondary">Apply Filters</button>
        <?php if ($statusFilter !== '' || $reservationSearch !== ''): ?><a href="reservations.php" class="text-link">Clear</a><?php endif; ?>
    </form>
    <?php endif; ?>
    <?php require __DIR__ . '/reservation-table.php'; ?>
    <?php pager($pager); ?>
    <?php if (!$isAdmin): ?><p class="hint">Guests can cancel pending or confirmed reservations. To change dates or room, cancel and rebook.</p><?php endif; ?>
</section>
