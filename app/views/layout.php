<?php
$navigation = DESK_PAGES;
if (!$isAdmin) {
    unset($navigation['guests']);
}
if (!$user) {
    unset($navigation['payments']);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $page === 'home' ? '' : h(DESK_PAGES[$page][1]) . ' | ' ?>Hotel Reservation Desk</title>
    <link rel="stylesheet" href="style.css">
    <?php if ($page === 'booking' && !$unavailable && !$accessMessage): ?><script src="booking.js" defer></script><?php endif; ?>
</head>
<body class="<?= $page === 'home' ? 'home-page' : 'task-page' ?>">
<a class="skip-link" href="#main">Skip to content</a>
<header class="hero">
    <div class="wrap">
        <div class="bar">
            <a class="brand" href="./" aria-label="Hotel Reservation Desk home">
                <img src="garden-stay-logo.png" alt="" width="1678" height="937">
            </a>
            <form class="room-search" method="get" action="rooms.php#room-list-title" role="search" aria-label="Room directory">
                <input name="q" type="search" aria-label="Search rooms" placeholder="Search rooms" maxlength="80" value="<?= h($roomSearch) ?>">
                <button type="submit">Search</button>
            </form>
            <nav class="main-nav" aria-label="Main">
                <?php foreach ($navigation as $key => [$url, $label]): ?>
                    <a href="<?= h($url) ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= h($key === 'account' && $user ? 'Account' : $label) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="hero-copy">
            <h1 id="page-title"><?= h(DESK_PAGES[$page][2]) ?></h1>
            <?php if ($page === 'home'): ?>
                <div class="hero-actions">
                    <a class="button-link" href="booking.php">Book a room</a>
                    <a class="button-link hero-secondary" href="reservations.php">Reservations</a>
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
            <?php if (!$user): ?><a class="button-link" href="account.php">Sign in</a><?php endif; ?>
        </section>
    <?php else: ?>
        <?php require __DIR__ . '/' . $page . '.php'; ?>
    <?php endif; ?>
</main>
<footer class="site-footer">
    <div class="wrap footer-content">
        <a class="footer-brand" href="./">Hotel Reservation Desk</a>
        <nav aria-label="Footer">
            <?php foreach ($navigation as $key => [$url, $label]): ?>
                <a href="<?= h($url) ?>"<?= $key === $page ? ' aria-current="page"' : '' ?>><?= h($key === 'account' && $user ? 'Account' : $label) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</footer>
</body>
</html>
