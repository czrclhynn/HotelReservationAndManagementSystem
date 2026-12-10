<section class="panel">
    <h2>Reservation activity <span class="count num"><?= h($pager['total']) ?> entries</span></h2>
    <div class="table-frame" tabindex="0" role="region" aria-label="Reservation activity"><table>
        <thead><tr><th scope="col">Time</th><th scope="col">Ref</th><th scope="col">Guest</th><th scope="col">Room</th><th scope="col">Event</th><th scope="col">Change</th></tr></thead>
        <tbody>
        <?php foreach ($audit as $entry): ?>
            <tr>
                <td class="num"><?= h($entry['changed_at']) ?></td>
                <td class="num"><a href="reservations.php?q=<?= h(urlencode('#' . $entry['reservation_id'])) ?>">R-<?= h(str_pad((string) $entry['reservation_id'], 4, '0', STR_PAD_LEFT)) ?></a></td>
                <td><?= h($entry['guest_name']) ?></td>
                <td class="num"><?= h($entry['room_number']) ?></td>
                <td><?= $entry['previous_status'] === null ? 'Created' : 'Status change' ?></td>
                <td><?= $entry['previous_status'] === null ? '' : pill($entry['previous_status']) . ' → ' ?><?= pill($entry['new_status']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$audit): ?><tr><td colspan="6" class="empty-cell">No reservation activity yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php pager($pager); ?>
</section>
