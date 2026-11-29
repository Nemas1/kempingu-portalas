<?php if ($page === 'login'): ?>

    <h1>Prisijungimas</h1>
    <form
        method="post"
        class="card"
        action="<?= h(url('login')) ?>"
    >
        <?= form_fields('login') ?>
        <label>Prisijungimo vardas
            <input
                name="prisijungimoVardas"
                value="<?= field('prisijungimoVardas') ?>"
                required
                maxlength="50"
                autocomplete="username"
            >
        </label>
        <label>Slaptažodis
            <input
                type="password"
                name="slaptazodis"
                required
                maxlength="72"
                autocomplete="current-password"
            >
        </label>
        <button type="submit">Prisijungti</button>
        <p>Neturite paskyros? <a href="<?= h(url('register')) ?>">Registruotis</a>
        </p>
    </form>

<?php elseif ($page === 'register'): ?>

    <h1>Kliento registracija</h1>
    <form
        method="post"
        class="card"
        action="<?= h(url('register')) ?>"
    >
        <?= form_fields('register') ?>
        <?php
        $isRegistration = true;
        require __DIR__ . '/partials/account-fields.php';
        ?>
        <button type="submit">Registruotis</button>
    </form>

<?php endif; ?>
