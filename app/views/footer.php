<?php
$contactEmail = filter_var(trim(getenv('HOTEL_CONTACT_EMAIL') ?: ''), FILTER_VALIDATE_EMAIL);
$contactPhone = trim(getenv('HOTEL_CONTACT_PHONE') ?: '');
$dialNumber = preg_replace('/[^+0-9]/', '', $contactPhone);
?>
<footer class="site-footer">
    <div class="wrap">
        <div class="footer-content">
            <div class="footer-about">
                <a class="brand" href="./" aria-label="Garden Stay home">
                    <img src="garden-stay-logo.png" alt="" width="1678" height="937">
                </a>
                <h2>Garden Stay Hotel &amp; Reservations</h2>
                <p>Explore our rooms, check availability, and manage your stay in one place.</p>
            </div>
            <div>
                <h2><?= $isAdmin ? 'Front desk' : 'Explore Garden Stay' ?></h2>
                <nav aria-label="Footer">
                    <?php foreach ($navigation as $key => $label): ?>
                        <a href="<?= h(DESK_PAGES[$key][0]) ?>"><?= h($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <div>
                <h2>Contact the front desk</h2>
                <p>For help with your booking or stay, speak with the Garden Stay front desk.</p>
                <?php if ($contactEmail || $dialNumber): ?>
                    <address>
                        <?php if ($contactEmail): ?><a href="mailto:<?= h($contactEmail) ?>"><?= h($contactEmail) ?></a><?php endif; ?>
                        <?php if ($dialNumber): ?><a href="tel:<?= h($dialNumber) ?>"><?= h($contactPhone) ?></a><?php endif; ?>
                    </address>
                <?php endif; ?>
                <?php if (!$user): ?>
                    <a class="footer-staff-link" href="staff-login.php">Staff sign-in</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="footer-bottom">&copy; <?= h(date('Y')) ?> Garden Stay</div>
    </div>
</footer>
