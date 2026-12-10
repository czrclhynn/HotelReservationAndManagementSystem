<?php showFlash($flash, true); ?>
<?php if (!$user): ?>
    <section class="panel"><p>Guests need an account to book. <a href="signin.php?next=booking">Sign in</a> or <a href="register.php?next=booking">create a guest account</a>.</p></section>
<?php endif; ?>
<?php $bookingBase = 'booking.php'; $desk = false; require __DIR__ . '/booking-flow.php'; ?>
