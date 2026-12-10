<?php
// Expects $active (home) or $reservations (reservations page); $isAdmin; optional $returnTo
$rows = $rows ?? ($active ?? []);
$returnTo = $page === 'home' ? 'desk' : '';
?>
<div class="table-frame" tabindex="0" role="region" aria-label="Reservations"><table>
    <thead><tr><th scope="col">Ref</th><?php if ($isAdmin): ?><th scope="col">Guest</th><?php endif; ?><th scope="col">Room</th><th scope="col">Check-in</th><th scope="col">Check-out</th><th scope="col" class="r">Party</th><th scope="col" class="r">Est. total</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr id="reservation-<?= h($r['id']) ?>">
            <td class="num">R-<?= h(str_pad((string) $r['id'], 4, '0', STR_PAD_LEFT)) ?></td>
            <?php if ($isAdmin): ?><td><?= h($r['guest_name']) ?></td><?php endif; ?>
            <td class="num"><?= h($r['room_number']) ?></td>
            <td class="num"><?= h($r['arrival']) ?></td>
            <td class="num"><?= h($r['departure']) ?></td>
            <td class="num r"><?= h($r['party_size']) ?></td>
            <td class="num r"><?= h(number_format((float) $r['estimated_stay_total'], 2)) ?></td>
            <td><?= pill($r['status']) ?></td>
            <td class="actions"><?php
                if ($isAdmin) {
                    statusActions($r, $returnTo);
                } elseif (in_array($r['status'], ['pending', 'confirmed'], true)) {
                    statusActions($r, $returnTo, true);
                }
            ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="<?= $isAdmin ? 9 : 8 ?>" class="empty-cell">No reservations to show.</td></tr><?php endif; ?>
    </tbody>
</table></div>
