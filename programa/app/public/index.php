<?php
require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/booking.php';
require dirname(__DIR__) . '/actions.php';

$pages = [
    'home' => ['Kempingai', 'home'],
    'camp' => ['Kempingo informacija', 'camp'],
    'login' => ['Prisijungimas', 'account'],
    'register' => ['Registracija', 'account'],
    'reservations' => ['Rezervacijos', 'reservations'],
    'messages' => ['Žinutės', 'messages'],
    'manage' => ['Mano kempingai', 'manage'],
    'users' => ['Naudotojai', 'users'],
    'camps' => ['Kempingų valdymas', 'camps'],
    'food' => ['Mano patiekalai', 'food'],
    'moderation' => ['Atsiliepimų priežiūra', 'moderation']
];
$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';
if (!isset($pages[$page])) {
    http_response_code(404);
    $page = 'home';
}
[$title, $view] = $pages[$page];
$error = null;
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        handle_action(input('action'));
    }
} catch (Throwable $exception) {
    $error = error_message($exception);
}

// Puslapis rodomas ir po klaidos, kad formoje liktų įvesti duomenys.
ob_start();
try {
    $currentUser = user();
    require dirname(__DIR__) . '/pages/' . $view . '.php';
    $content = ob_get_clean();
} catch (Throwable $exception) {
    ob_end_clean();
    $content = '';
    if (!$error) {
        $error = error_message($exception);
    }
}
$currentUser ??= null;
$menu = match ($currentUser['role'] ?? null) {
    'klientas' => ['reservations' => 'Rezervacijos', 'messages' => 'Žinutės'],
    'kempingoAdministratorius' => [
        'reservations' => 'Rezervacijos', 'messages' => 'Žinutės', 'manage' => 'Mano kempingai'
    ],
    'maistoTiekejas' => ['food' => 'Mano patiekalai'],
    'portaloAdministratorius' => [
        'users' => 'Naudotojai', 'camps' => 'Kempingų valdymas', 'moderation' => 'Atsiliepimai'
    ],
    default => ['login' => 'Prisijungti', 'register' => 'Registruotis']
};
?>

<!doctype html>
<html lang="lt">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= h($title) ?> · Kempingų portalas</title>
        <link rel="stylesheet" href="/style.css">
    </head>

    <body>
        <header>
            <div>
                <a class="brand" href="<?= h(url()) ?>">Kempingų portalas</a>
                <nav aria-label="Pagrindinis meniu">
                    <a href="<?= h(url()) ?>">Kempingai</a>

                    <?php foreach ($menu as $route => $label): ?>
                        <a href="<?= h(url($route)) ?>"><?= h($label) ?></a>
                    <?php endforeach; ?>

                    <?php if ($currentUser): ?>
                        <form method="post" class="inline" action="<?= h(url()) ?>">
                            <?= form_fields('logout') ?>
                            <button type="submit">Atsijungti</button>
                        </form>
                    <?php endif; ?>
                </nav>
            </div>
        </header>
        <main>

            <?php if ($currentUser): ?>
                <p class="muted">
                    Prisijungęs: <?= h($currentUser['vardas'] . ' ' . $currentUser['pavarde']) ?>
                    · <?= h(role_label($currentUser['role'])) ?>
                </p>
            <?php endif; ?>

            <?php if (isset($_SESSION['flash'])): ?>
                <div class="notice" role="status"><?= h($_SESSION['flash']) ?></div>
            <?php
                unset($_SESSION['flash']);
            endif;
            ?>

            <?php if ($error): ?>
                <div class="error" role="alert"><?= h($error) ?></div>
            <?php endif; ?>

            <?= $content ?>

            <?php if ($content === '' && !$currentUser): ?>
                <p>
                    <a href="<?= h(url('login')) ?>">Prisijungti</a> · <a href="<?= h(url()) ?>">Grįžti į
                        kempingų sąrašą</a>
                </p>
            <?php endif; ?>

        </main>
    </body>

</html>
