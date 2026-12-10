<?php showFlash($flash); ?>
<section class="panel">
    <h2>Record a mock payment</h2>
    <p>Choose a reservation and simulate a payment. This demo does not collect payment details or move money.</p>
    <?php if (!$balances): ?>
        <p class="empty">No reservations have a balance to pay.</p>
    <?php else: ?>
        <form method="post" action="payments.php" class="fields">
            <?php csrf(); ?><input type="hidden" name="action" value="payment">
            <input type="hidden" name="request_token" value="<?= h(bin2hex(random_bytes(32))) ?>">
            <label>Reservation<select name="reservation_id" required>
                <option value="">Select reservation</option>
                <?php foreach ($balances as $balance): ?>
                    <option value="<?= h($balance['id']) ?>">#<?= h($balance['id']) ?> · Room <?= h($balance['room_number']) ?> · <?= h(peso($balance['balance'])) ?> due</option>
                <?php endforeach; ?>
            </select></label>
            <label>Amount (PHP)<input type="number" name="amount" min="0.01" step="0.01" required></label>
            <label>Method<select name="method" required>
                <?php foreach (PAYMENT_METHODS as $value => $label): ?>
                    <option value="<?= h($value) ?>"><?= h($label) ?></option>
                <?php endforeach; ?>
            </select></label>
            <label>Mock outcome<select name="outcome"><option value="success">Success</option><option value="failed">Failed</option></select></label>
            <button>Record mock payment</button>
        </form>
    <?php endif; ?>
</section>
<section class="panel">
    <h2>Payment history</h2>
    <?php if (!$payments): ?>
        <p class="empty">No mock payments recorded yet.</p>
    <?php else: ?>
        <ul class="records">
            <?php foreach ($payments as $payment): ?>
                <li>
                    <strong><?= h(peso($payment['amount'])) ?></strong>
                    · <?= h(PAYMENT_METHODS[$payment['method']]) ?>
                    · <span class="status"><?= h(ucfirst($payment['status'])) ?></span>
                    <small>Reservation #<?= h($payment['reservation_id']) ?> · <?= h($payment['full_name']) ?> · <?= h($payment['paid_at']) ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
