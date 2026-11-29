<?php
$id = positive_id($_GET['id'] ?? '');
$role = $currentUser['role'] ?? null;
if ($role === 'kempingoAdministratorius') {
    $camp = owned_camp($id, $currentUser);
} else {
    $camp = one('SELECT * FROM kempingai WHERE id=?', [$id]);
    if (!$camp || (!$camp['aktyvus'] && $role !== 'portaloAdministratorius')) {
        http_response_code(404);
        throw new RuntimeException('Kempingas nerastas.');
    }
}
$canReserve = $role === 'klientas' && $camp['aktyvus'];
$dishes = $canReserve ? rows(
    "SELECT p.pavadinimas, p.kaina, u.vardas, u.pavarde FROM patiekalai p
     JOIN naudotojai u ON u.id=p.tiekejoId
     WHERE p.aktyvus=1 AND u.role='maistoTiekejas' AND u.busena='aktyvi'
     ORDER BY p.pavadinimas"
) : [];
$services = rows(
    'SELECT p.*, t.pavadinimas AS tipas FROM paslaugos p JOIN paslaugu_tipai t ON t.id=p.tipoId
     WHERE p.kempingoId=? AND p.aktyvi=1 ORDER BY p.id',
    [$id]
);
$reviews = rows(
    'SELECT a.*, u.vardas FROM atsiliepimai a JOIN rezervacijos r ON r.id=a.rezervacijosId JOIN
     naudotojai u ON u.id=r.klientoId WHERE r.kempingoId=? AND a.pasleptas=0 ORDER BY
     a.sukurimoData DESC',
    [$id]
);
$start = input(
    'pradziosData',
    is_string($_GET['pradziosData'] ?? null)
        ? $_GET['pradziosData']
        : date('Y-m-d', strtotime('+1 day'))
);
$end = input(
    'pabaigosData',
    is_string($_GET['pabaigosData'] ?? null)
        ? $_GET['pabaigosData']
        : date('Y-m-d', strtotime('+3 days'))
);
$dateError = null;
try {
    $days = validate_booking_dates($start, $end);
} catch (RuntimeException $e) {
    $dateError = $e->getMessage();
}
?>

<h1><?= h($camp['pavadinimas']) ?></h1>

<?php if (!$camp['aktyvus']): ?>
    <p class="error">Kempingas neaktyvus.</p>
<?php endif; ?>

<p><?= h($camp['miestas'] . ', ' . $camp['adresas']) ?></p>
<p class="text"><?= h($camp['aprasymas']) ?></p>
<p>Kontaktai: <?= h($camp['kontaktinisElPastas']) ?> · <?= h($camp['telefonas']) ?></p>
<h2>Paslaugos ir rezervavimas</h2>
<p>Visos paslaugos rezervuojamos paromis. Išvykimo diena neįskaičiuojama.</p>
<form method="get" class="card">
    <input
        type="hidden"
        name="page"
        value="camp"
    >
    <input
        type="hidden"
        name="id"
        value="<?= $id ?>"
    >
    <label>Atvykimas
        <input
            type="date"
            name="pradziosData"
            value="<?= h($start) ?>"
            min="<?= date('Y-m-d') ?>"
            required
        >
    </label>
    <label>Išvykimas
        <input
            type="date"
            name="pabaigosData"
            value="<?= h($end) ?>"
            min="<?= date('Y-m-d') ?>"
            required
        >
    </label>
    <button type="submit">Tikrinti prieinamumą</button>
</form>

<?php if ($dateError): ?>
    <p class="error"><?= h($dateError) ?></p>
<?php endif; ?>

<form method="post" action="<?= h(url('camp', ['id' => $id])) ?>">
    <?= form_fields('reserve', [
        'campId' => $id,
        'pradziosData' => $start,
        'pabaigosData' => $end,
    ]) ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Paslauga</th>
                    <th>Vieneto kaina parai</th>
                    <th>Laisva visam laikotarpiui</th>
                    <th>Pasirinkti kiekį</th>
                </tr>
            </thead>
            <tbody>

                <?php
                foreach ($services as $service):
                    $free = $dateError
                        ? null
                        : max(
                            0,
                            (int) $service['bendrasKiekis'] - peak_reserved((int) $service['id'], $start, $end)
                        );
                    ?>

                    <tr>
                        <td>
                            <strong><?= h($service['pavadinimas']) ?></strong>
                            <br>
                            <span class="small"><?= h($service['tipas']) ?></span>
                            <p class="small text"><?= h($service['aprasymas']) ?></p>
                        </td>
                        <td><?= h(euros(cents($service['parosKaina']))) ?></td>
                        <td><?= $free === null ? 'Patikslinkite datas' : $free ?></td>
                        <td>
                            <label class="small">Kiekis
                                <input
                                    aria-label="<?= h($service['pavadinimas']) ?>: kiekis"
                                    type="number"
                                    name="kiekis[<?= (int) $service['id'] ?>]"
                                    value="<?= h(
                                        is_scalar($_POST['kiekis'][$service['id']] ?? null)
                                            ? $_POST['kiekis'][$service['id']]
                                            : '0'
                                    ) ?>"
                                    min="0"
                                    max="100000"
                                    step="1"
                                >
                            </label>
                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (!$services): ?>
                    <tr>
                        <td colspan="4">Aktyvių paslaugų nėra.</td>
                    </tr>
                <?php endif; ?>

            </tbody>
        </table>
    </div>

    <?php if ($canReserve): ?>

        <p>Pasirinktas laikotarpis:
            <?= h($start . ' – ' . $end) ?><?= $dateError ? '' : ' (' . $days . ' paros)' ?>.
            Suma bus apskaičiuota pagal
            pasirinktus kiekius ir pateikta rezervacijoje.</p>
        <label>Ar pageidaujate maitinimo?
            <select name="pageidaujaMaitinimo">
                <option value="0"<?= selected(input('pageidaujaMaitinimo', '0'), '0') ?>>Ne</option>
                <option value="1"<?= selected(input('pageidaujaMaitinimo'), '1') ?>>Taip</option>
            </select>
        </label>
        <?php if ($dishes): ?>
            <details>
                <summary>Tiekėjų patiekalai ir kainos</summary>
                <ul>
                    <?php foreach ($dishes as $dish): ?>
                        <li>
                            <?= h($dish['pavadinimas']) ?> · <?= h(euros(cents($dish['kaina']))) ?>
                            (<?= h($dish['vardas'] . ' ' . $dish['pavarde']) ?>)
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endif; ?>
        <p>Maitinimo pageidavimą matys kempingo administratorius. Paslaugų suma maitinimo neapima.</p>
        <p>Rezervaciją peržiūrės kempingo administratorius. Patvirtinus gausite pranešimą el. paštu.</p>
        <button type="submit">Pateikti rezervaciją</button>

    <?php elseif (!$currentUser): ?>
        <p>
            <a href="<?= h(url('login')) ?>">Prisijunkite</a>, kad galėtumėte rezervuoti paslaugas.
        </p>
    <?php endif; ?>

</form>

<?php if ($currentUser && $currentUser['role'] === 'klientas'): ?>
    <p>
        <a href="<?= h(url('messages', ['new' => $id])) ?>">Parašyti kempingui</a>
    </p>
<?php endif; ?>

<h2>Atsiliepimai</h2>
<p><?= !$reviews
    ? 'Dar nėra atsiliepimų.'
    : 'Reitingas: ' .
        h(
            number_format(
                array_sum(array_column($reviews, 'ivertinimas')) / count($reviews),
                1,
                ',',
                ''
            )
        ) .
        ' / 5 (' .
        count($reviews) .
        ' atsiliepimai)' ?></p>

<?php foreach ($reviews as $review): ?>
    <article class="card">
        <strong><?= h($review['vardas']) ?> · <?= (int) $review['ivertinimas'] ?> / 5</strong>
        <p class="text"><?= h($review['komentaras']) ?></p>
        <small><?= h(local_time($review['sukurimoData'])) ?></small>
    </article>
<?php endforeach; ?>
