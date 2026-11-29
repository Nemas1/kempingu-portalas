<?php
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$where = 'k.aktyvus=1 AND (k.pavadinimas LIKE ? OR k.miestas LIKE ?)';
$params = ['%' . $search . '%', '%' . $search . '%'];
if (($currentUser['role'] ?? '') === 'kempingoAdministratorius') {
    $where .= ' AND k.administratoriausId=?';
    $params[] = $currentUser['id'];
}
$camps = rows(
    "SELECT k.*, (SELECT AVG(a.ivertinimas) FROM atsiliepimai a JOIN rezervacijos r ON
     r.id=a.rezervacijosId WHERE r.kempingoId=k.id AND a.pasleptas=0) AS reitingas, (SELECT
     COUNT(*) FROM atsiliepimai a JOIN rezervacijos r ON r.id=a.rezervacijosId WHERE
     r.kempingoId=k.id AND a.pasleptas=0) AS vertinimu FROM kempingai k
     WHERE $where ORDER BY k.pavadinimas",
    $params
);
?>

<h1>Kempingų portalas</h1>
<p class="muted">Autorius: <?= h(getenv('APP_AUTHOR') ?: 'Vardas Pavardė') ?></p>
<p>Raskite vietą poilsiui, rezervuokite paslaugas ir susisiekite su kempingo administracija.</p>
<form method="get" class="card">
    <input
        type="hidden"
        name="page"
        value="home"
    >
    <label>Pavadinimas arba miestas
        <input
            name="q"
            value="<?= h($search) ?>"
            maxlength="150"
        >
    </label>
    <button type="submit">Ieškoti</button>
    <a href="<?= h(url()) ?>">Rodyti visus</a>
</form>

<?php if (!$camps): ?>
    <p>Pagal pasirinktus kriterijus kempingų nerasta.</p>
<?php endif; ?>

<div>

    <?php foreach ($camps as $camp): ?>

        <article class="card">
            <h2><?= h($camp['pavadinimas']) ?></h2>
            <p><?= h($camp['miestas']) ?> · <?= h($camp['adresas']) ?></p>
            <p><?= $camp['reitingas'] === null
                ? 'Dar nėra atsiliepimų'
                : 'Reitingas: ' .
                    h(number_format((float) $camp['reitingas'], 1, ',', '')) .
                    ' / 5 (' .
                    h($camp['vertinimu']) .
                    ')' ?></p>
            <p class="text"><?= h($camp['aprasymas']) ?></p>
            <a href="<?= h(url('camp', ['id' => $camp['id']])) ?>">Peržiūrėti kempingą</a>
        </article>

    <?php endforeach; ?>

</div>
