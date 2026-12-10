<?php showFlash($flash); ?>
<section class="panel" aria-labelledby="reservation-list-title">
    <h2 id="reservation-list-title">Reservation list</h2>
    <div class="table-frame">
        <table aria-labelledby="reservation-list-title" role="table">
            <thead role="rowgroup"><tr role="row">
                <th scope="col" role="columnheader">ID</th>
                <th scope="col" role="columnheader">Guest / room</th>
                <th scope="col" role="columnheader">Stay</th>
                <th scope="col" role="columnheader">Party</th>
                <th scope="col" role="columnheader">Est. total</th>
                <th scope="col" role="columnheader">Status</th>
                <th scope="col" role="columnheader">Actions</th>
            </tr></thead>
            <tbody role="rowgroup">
            <?php foreach ($reservations as $reservation): ?>
                <tr id="reservation-<?= h($reservation['id']) ?>" role="row">
                    <td role="cell" class="reservation-id">#<?= h($reservation['id']) ?></td>
                    <td role="cell" class="reservation-guest"><?= h($reservation['guest_name']) ?><small>Room <?= h($reservation['room_number']) ?></small></td>
                    <td role="cell" class="reservation-stay"><span class="mobile-label" aria-hidden="true">Stay</span><?= h($reservation['arrival']) ?><small>to <?= h($reservation['departure']) ?></small></td>
                    <td role="cell" class="reservation-party"><span class="mobile-label" aria-hidden="true">Party</span><?= h($reservation['party_size']) ?></td>
                    <td role="cell" class="reservation-total"><span class="mobile-label" aria-hidden="true">Est. total</span><?= h(peso($reservation['estimated_stay_total'])) ?></td>
                    <td role="cell" class="reservation-status"><span class="status <?= h($reservation['status']) ?>"><?= h(STATUS_LABELS[$reservation['status']]) ?></span></td>
                    <td role="cell" class="reservation-actions">
                        <div class="actions"><?php
                            foreach (($isAdmin ? STATUS_ACTIONS[$reservation['status']] ?? [] : []) as $target => $label): ?>
                                <form method="post" action="reservations.php">
                                    <?php csrf(); ?><input type="hidden" name="action" value="status">
                                    <input type="hidden" name="id" value="<?= h($reservation['id']) ?>">
                                    <button type="submit" class="secondary" name="status" value="<?= h($target) ?>"><?= h($label) ?></button>
                                </form>
                            <?php endforeach;
                        ?></div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reservations): ?><tr role="row"><td role="cell" colspan="7" class="reservation-empty">No reservations yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($isAdmin): ?>
    <details class="activity">
        <summary>Recent reservation activity</summary>
        <ul>
            <?php foreach ($audit as $entry): ?>
                <li><a href="#reservation-<?= h($entry['reservation_id']) ?>">#<?= h($entry['reservation_id']) ?></a> · <?= h($entry['previous_status'] ? STATUS_LABELS[$entry['previous_status']] . ' → ' : '') ?><?= h(STATUS_LABELS[$entry['new_status']]) ?> · <time><?= h($entry['changed_at']) ?></time></li>
            <?php endforeach; ?>
            <?php if (!$audit): ?><li>No status activity yet.</li><?php endif; ?>
        </ul>
    </details>
    <?php endif; ?>
</section>
