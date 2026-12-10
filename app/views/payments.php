<?php showFlash($flash); ?>
<div class="two-col">
<section class="panel">
    <h2>Record payment (mock)</h2>
    <p class="hint">Demo only. No payment details are collected and no money moves.</p>
    <?php if (!$balances): ?>
        <p class="empty">No reservations have a balance to pay.</p>
    <?php else: ?>
        <form method="post" action="payments.php" class="fields">
            <?php csrf(); ?><input type="hidden" name="action" value="payment">
            <input type="hidden" name="request_token" value="<?= h(bin2hex(random_bytes(32))) ?>">
            <label>Reservation<select name="reservation_id" required>
                <option value="">Select reservation</option>
                <?php foreach ($balances as $balance): ?>
                    <option value="<?= h($balance['id']) ?>">R-<?= h(str_pad((string) $balance['id'], 4, '0', STR_PAD_LEFT)) ?> · Room <?= h($balance['room_number']) ?> · <?= h(peso($balance['balance'])) ?> due</option>
                <?php endforeach; ?>
            </select></label>
            <label>Amount (PHP)<input type="number" name="amount" min="0.01" step="0.01" required></label>
            <label>Method<select name="method" required>
                <?php foreach (PAYMENT_METHODS as $value => $label): ?><option value="<?= h($value) ?>"><?= h($label) ?></option><?php endforeach; ?>
            </select></label>
            <label>Mock outcome<select name="outcome"><option value="success">Success</option><option value="failed">Failed</option></select></label>
            <button type="submit">Record Payment</button>
        </form>
    <?php endif; ?>
</section>
<section class="panel">
    <h2>Payment history</h2>
    <div class="table-frame" tabindex="0" role="region" aria-label="Payment history"><table>
        <thead><tr><th scope="col">Ref</th><th scope="col">Guest</th><th scope="col">Method</th><th scope="col" class="r">Amount</th><th scope="col">Result</th><th scope="col">Paid at</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $payment): ?>
            <tr><td class="num">R-<?= h(str_pad((string) $payment['reservation_id'], 4, '0', STR_PAD_LEFT)) ?></td><td><?= h($payment['full_name']) ?></td>
            <td><?= h(PAYMENT_METHODS[$payment['method']]) ?></td><td class="num r"><?= h(number_format((float) $payment['amount'], 2)) ?></td>
            <td><?= pill($payment['status']) ?></td><td class="num"><?= h($payment['paid_at']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$payments): ?><tr><td colspan="6" class="empty-cell">No mock payments recorded yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>
</div>
