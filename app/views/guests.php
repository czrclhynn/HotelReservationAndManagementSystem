<?php showFlash($flash); ?>
<section class="panel">
    <h2><?= $editGuest ? 'Edit guest' : 'Add guest' ?></h2>
    <form method="post" action="guests.php" class="fields inline-fields">
        <?php csrf(); ?><input type="hidden" name="action" value="guest">
        <?php if ($editGuest): ?><input type="hidden" name="id" value="<?= h($editGuest['id']) ?>"><?php endif; ?>
        <?php guestFields($editGuest ?? []); ?>
        <button type="submit"><?= $editGuest ? 'Save Guest' : 'Add Guest' ?></button>
        <?php if ($editGuest): ?><a class="text-link" href="guests.php">Cancel</a><?php endif; ?>
    </form>
</section>
<section class="panel">
    <h2>Guest directory <span class="count num"><?= h($pager['total']) ?></span></h2>
    <div class="table-frame" tabindex="0" role="region" aria-label="Guest directory"><table>
        <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Phone</th><th scope="col"><span class="visually-hidden">Action</span></th></tr></thead>
        <tbody>
        <?php foreach ($guests as $guest): ?>
            <tr><td><?= h($guest['full_name']) ?></td><td><?= h($guest['email']) ?></td><td class="num"><?= h($guest['phone'] ?? '—') ?></td>
            <td><a class="button-link secondary small" href="<?= h('guests.php?' . http_build_query(['edit' => $guest['id']])) ?>">Edit</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$guests): ?><tr><td colspan="4" class="empty-cell">No guests have been added yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php pager($pager); ?>
</section>
