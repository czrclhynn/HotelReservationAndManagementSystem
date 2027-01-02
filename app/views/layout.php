<?php
if ($isAdmin) {
    $navigation = ['home' => 'Desk', 'reservations' => 'Reservations', 'guests' => 'Guests', 'rooms' => 'Rooms',
        'payments' => 'Payments', 'audit' => 'Audit Log'];
} elseif ($user) {
    $navigation = ['home' => 'Home', 'booking' => 'Book a Room', 'reservations' => 'My Reservations',
        'rooms' => 'Rooms', 'payments' => 'Payments'];
} else {
    $navigation = ['home' => 'Home', 'booking' => 'Book a Room', 'rooms' => 'Rooms'];
}
$isHero = $page === 'home' && !$isAdmin;
$pageTitle = $page === 'home' ? ($isAdmin ? 'Front desk' : 'A warm welcome starts here.') : DESK_PAGES[$page][2];
if ($page === 'reservations' && !$isAdmin) {
    $pageTitle = 'My reservations';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isHero ? '' : h($pageTitle) . ' | ' ?>Hotel Reservation Desk</title>
    <link rel="stylesheet" href="style.css">
    <?php if (in_array($page, AUTH_PAGES, true)): ?><script src="auth.js" defer></script><?php endif; ?>
    <?php if (($page === 'booking' || ($page === 'home' && $isAdmin)) && !$unavailable && !$accessMessage && $user): ?><script src="booking.js" defer></script><?php endif; ?>
    <?php if (!$unavailable && !$accessMessage): ?><script src="api.js" defer></script><script src="desk-api.js" defer></script><?php endif; ?>
</head>
<body class="<?= $isHero ? 'home-page' : ($isAdmin ? 'task-page staff-page' : 'task-page') ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="hero">
    <div class="wrap">
        <div class="bar">
            <a class="brand" href="./" aria-label="Hotel Reservation Desk home">
                <img src="garden-stay-logo.png" alt="" width="1678" height="937">
            </a>
            <form class="room-search" method="get" action="rooms.php" role="search" aria-label="Room directory">
                <input name="q" type="search" aria-label="Search rooms" placeholder="Search rooms" maxlength="80" value="<?= h($roomSearch) ?>">
                <button type="submit">Search</button>
            </form>
            <nav class="main-nav" aria-label="Main">
                <?php foreach ($navigation as $key => $label): ?>
                    <a href="<?= h(DESK_PAGES[$key][0]) ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="session">
                <?php if ($user): ?>
                    <a href="account.php"><?= h($user['full_name']) ?> · <?= $isAdmin ? 'Front desk' : 'Guest' ?></a>
                    <form method="post" action="account.php" class="inline">
                        <?php csrf(); ?><input type="hidden" name="action" value="logout"><button type="submit">Sign out</button>
                    </form>
                <?php else: ?>
                    <a href="staff-login.php"<?= $page === 'staff-login' ? ' aria-current="page"' : '' ?>>Staff sign-in</a>
                    <a class="button-link" href="signin.php">Sign in</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-copy">
            <h1 id="page-title"><?= h($pageTitle) ?></h1>
            <?php if ($isHero): ?>
                <div class="hero-actions">
                    <a class="button-link" href="booking.php">Book a room</a>
                    <a class="button-link hero-secondary" href="<?= $user ? 'reservations.php' : 'rooms.php' ?>"><?= $user ? 'My reservations' : 'View rooms' ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="wrap" id="main" tabindex="-1">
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
<?php require __DIR__ . '/footer.php'; ?>
</body>
</html>
