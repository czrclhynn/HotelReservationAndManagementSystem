<?php
if ($isAdmin) {
    $navigation = ['home' => 'Desk', 'reservations' => 'Reservations', 'guests' => 'Guests', 'rooms' => 'Rooms',
        'payments' => 'Payments', 'audit' => 'Audit Log'];
} elseif ($user) {
    $navigation = ['home' => 'Home', 'booking' => 'Book a Room', 'reservations' => 'My Reservations',
        'rooms' => 'Rooms', 'payments' => 'Payments'];
} else {
    $navigation = ['home' => 'Home', 'rooms' => 'Rooms', 'booking' => 'Book a Room'];
}
$pageTitle = $page === 'home' ? ($isAdmin ? 'Front desk' : 'Availability') : DESK_PAGES[$page][2];
if ($page === 'reservations' && !$isAdmin) {
    $pageTitle = 'My reservations';
}
$isAuthPage = in_array($page, AUTH_PAGES, true);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?> | Hotel Reservation Desk</title>
    <link rel="stylesheet" href="style.css">
    <?php if (($page === 'booking' || ($page === 'home' && $isAdmin)) && !$unavailable && !$accessMessage && $user): ?><script src="booking.js" defer></script><?php endif; ?>
</head>
<body class="task-page">
<a class="skip-link" href="#main">Skip to content</a>
<header class="topbar">
    <div class="wrap bar">
        <a class="brand" href="./" aria-label="Garden Stay home"><img src="garden-stay-logo.png" alt="Garden Stay" width="1678" height="937"></a>
        <nav class="main-nav" aria-label="Main">
            <?php foreach ($navigation as $key => $label): ?>
                <a href="<?= h(DESK_PAGES[$key][0]) ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="session">
            <?php if ($user): ?>
                <a href="account.php" class="who"><?= h($user['full_name']) ?> · <?= $isAdmin ? 'Front desk' : 'Guest' ?></a>
                <form method="post" action="account.php" class="inline">
                    <?php csrf(); ?><input type="hidden" name="action" value="logout"><button type="submit" class="ghost small">Sign out</button>
                </form>
            <?php else: ?>
                <a href="staff-login.php"<?= $page === 'staff-login' ? ' aria-current="page"' : '' ?>>Staff sign-in</a>
                <a class="button-link small" href="signin.php">Sign in</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="wrap" id="main" tabindex="-1">
    <h1 class="page-title"><?= h($pageTitle) ?></h1>
    <?php if ($unavailable): ?>
        <section class="panel" aria-labelledby="unavailable-title">
            <h2 id="unavailable-title">Database unavailable</h2>
            <p>Check that MariaDB is running and that the local database configuration is correct.</p>
            <a class="button-link" href="<?= h(DESK_PAGES[$page][0]) ?>">Try again</a>
        </section>
    <?php elseif ($accessMessage): ?>
        <section class="panel">
            <p><?= h($accessMessage) ?></p>
            <?php if (!$user): ?><a class="button-link" href="<?= h($accessLogin) ?>"><?= $accessLogin === 'staff-login.php' ? 'Staff sign-in' : 'Sign in' ?></a><?php endif; ?>
        </section>
    <?php else: ?>
        <?php require __DIR__ . '/' . $page . '.php'; ?>
    <?php endif; ?>
</main>
<footer class="site-footer">
    <div class="wrap footer-content">
        <span>Garden Stay · Hotel Reservation Desk</span>
        <?php if (!$user): ?><a href="staff-login.php">Staff sign-in</a><?php endif; ?>
    </div>
</footer>
</body>
</html>
