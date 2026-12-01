<?php
$account = require_role('kempingoAdministratorius');
$myCamps = rows('SELECT * FROM kempingai WHERE administratoriausId=? ORDER BY pavadinimas', [
    $account['id']
]);
?>

<h1>Mano kempingai</h1>

<?php /* ?>
<form method="get" action="/index.php">
    <input type="hidden" name="page" value="messages">
    <button type="submit">Go home</button>
</form>

<a href="<?= h(url('home')) ?>"><button>Go home</button></a>
<?php */ ?>

<?php if (!$myCamps): ?>
    <p>Jums dar nepriskirta kempingų. Kreipkitės į portalo administratorių.</p>
<?php
    return;
endif;
?>

<div>
    <?php foreach ($myCamps as $item): ?>
        <a href="<?= h(url('manage', ['id' => $item['id']])) ?>"><?= h($item['pavadinimas']) ?></a>
    <?php endforeach; ?>
</div>

<?php
$campId = isset($_GET['id']) ? positive_id($_GET['id']) : (int) $myCamps[0]['id'];
$camp = owned_camp($campId, $account);
$types = rows('SELECT * FROM paslaugu_tipai ORDER BY id');
$services = rows('SELECT * FROM paslaugos WHERE kempingoId=? ORDER BY id', [$campId]);

/*
$sort = $_GET['sort'] ?? '';
if (!in_array($sort, ['name', 'price'], true)) {
    $sort = '';
}

$orderBy = match ($sort) {
    'name' => ' ORDER BY pavadinimas',
    'price' => ' ORDER BY parosKaina',
    default => ' ORDER BY id',
};

$services = rows('SELECT * FROM paslaugos WHERE kempingoId=?' . $orderBy, [$campId]);
*/
$edit = null;
if (!empty($_GET['service'])) {
    $edit = one('SELECT * FROM paslaugos WHERE id=? AND kempingoId=?', [
        positive_id($_GET['service']),
        $campId
    ]);
    if (!$edit) {
        throw new RuntimeException('Paslauga nerasta.');
    }
}
$campPost = input('action') === 'saveCamp';
$servicePost = input('action') === 'saveService';
?>

<h2><?= h($camp['pavadinimas']) ?></h2>
<details <?= $campPost ? ' open' : '' ?>>
    <summary>Kempingo informacija</summary>
    <form method="post" action="<?= h(url('manage', ['id' => $campId])) ?>">
        <?= form_fields('saveCamp', ['id' => $campId]) ?>

        <?php
        $campValues = $camp;
        $editingCamp = $campPost;
        require __DIR__ . '/partials/camp-fields.php';
        ?>
        <button type="submit">Išsaugoti kempingą</button>
    </form>
</details>
<h2>Paslaugos</h2>

<?php /* ?>
<form method="get" class="card">
    <input type="hidden" name="page" value="manage">
    <input type="hidden" name="id" value="<?= h($campId) ?>">
    <label>Rikiavimas
        <select name="sort">
            <option value=""<?= selected($sort, '') ?>>Be rikiavimo</option>
            <option value="name"<?= selected($sort, 'name') ?>>Pagal vardą</option>
            <option value="price"<?= selected($sort, 'price') ?>>Pagal kaina</option>
        </select>
    </label>
    <button type="submit">Rikiuoti</button>
</form>
<?php */ ?>

<p>
    <a href="<?= h(url('manage', ['id' => $campId])) ?>">Pridėti naują paslaugą</a> · <a href="<?= h(url('reservations')) ?>">Peržiūrėti
        rezervacijas</a>
</p>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Paslauga</th>
                <th>Kaina parai</th>
                <th>Bendras kiekis</th>
                <th>Būsena</th>
                <th>
                </th>
            </tr>
        </thead>
        <tbody>

            <?php foreach ($services as $service): ?>
                <tr>
                    <td><?= h($service['pavadinimas']) ?></td>
                    <td><?= h(euros(cents($service['parosKaina']))) ?></td>
                    <td><?= (int) $service['bendrasKiekis'] ?></td>
                    <td><?= $service['aktyvi'] ? 'Aktyvi' : 'Neaktyvi' ?></td>
                    <td>
                        <a href="<?= h(url('manage', ['id' => $campId, 'service' => $service['id']])) ?>">Redaguoti</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<form
    method="post"
    class="card"
    action="<?= h(url('manage', ['id' => $campId] + ($edit ? ['service' => $edit['id']] : []))) ?>"
>
    <h2><?= $edit ? 'Redaguoti paslaugą' : 'Nauja paslauga' ?></h2>
    <?= form_fields('saveService', [
        'campId' => $campId,
        'id' => $edit ? (int) $edit['id'] : '',
    ]) ?>
    <label>Pavadinimas
        <input
            name="pavadinimas"
            value="<?= h($servicePost ? input('pavadinimas') : $edit['pavadinimas'] ?? '') ?>"
            required
            maxlength="150"
        >
    </label>
    <label>Tipas<select name="tipoId">
            <?php foreach ($types as $type): ?>
                <option
                    value="<?= (int) $type['id'] ?>"
                    <?= selected(
                        $servicePost ? input('tipoId') : ($edit['tipoId'] ?? ''),
                        $type['id']
                    ) ?>
                ><?= h($type['pavadinimas']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Aprašymas
        <textarea
            name="aprasymas"
            required
            maxlength="2000"
        ><?= h($servicePost ? input('aprasymas') : $edit['aprasymas'] ?? '') ?></textarea>
    </label>
    <label>Vieneto kaina parai, Eur
        <input
            name="parosKaina"
            inputmode="decimal"
            value="<?= h($servicePost ? input('parosKaina') : $edit['parosKaina'] ?? '0.00') ?>"
            required
        >
    </label>
    <label>Bendras kiekis
        <input
            type="number"
            name="bendrasKiekis"
            value="<?= h($servicePost ? input('bendrasKiekis') : $edit['bendrasKiekis'] ?? '1') ?>"
            min="1"
            max="100000"
            required
        >
    </label>
    <label>
        <input
            type="checkbox"
            name="aktyvi"
            value="1"
            <?= checked($servicePost ? isset($_POST['aktyvi']) : (bool) ($edit['aktyvi'] ?? true)) ?>
        >Paslauga aktyvi
    </label>
    <button type="submit">Išsaugoti paslaugą</button>
</form>
