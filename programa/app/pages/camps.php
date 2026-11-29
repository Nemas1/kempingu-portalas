<?php
require_role('portaloAdministratorius');
$camps = rows(
    'SELECT k.*, u.prisijungimoVardas FROM kempingai k JOIN naudotojai u ON
     u.id=k.administratoriausId ORDER BY k.id'
);
$admins = rows(
    "SELECT * FROM naudotojai WHERE role='kempingoAdministratorius' AND busena='aktyvi' ORDER
     BY prisijungimoVardas"
);
$edit = null;
if (!empty($_GET['id'])) {
    $edit = one('SELECT * FROM kempingai WHERE id=?', [positive_id($_GET['id'])]);
    if (!$edit) {
        throw new RuntimeException('Kempingas nerastas.');
    }
}
$posted = input('action') === 'saveCamp';
?>

<h1>Kempingų valdymas</h1>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Kempingas</th>
                <th>Miestas</th>
                <th>Administratorius</th>
                <th>Būsena</th>
                <th>
                </th>
            </tr>
        </thead>
        <tbody>

            <?php foreach ($camps as $camp): ?>
                <tr>
                    <td><?= h($camp['pavadinimas']) ?></td>
                    <td><?= h($camp['miestas']) ?></td>
                    <td><?= h($camp['prisijungimoVardas']) ?></td>
                    <td><?= $camp['aktyvus'] ? 'Aktyvus' : 'Neaktyvus' ?></td>
                    <td>
                        <a href="<?= h(url('camps', ['id' => $camp['id']])) ?>">Redaguoti / perduoti</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<p>
    <a href="<?= h(url('camps')) ?>">Sukurti naują kempingą</a>
</p>
<form method="post" class="card">
    <h2><?= $edit ? 'Redaguoti kempingą' : 'Naujas kempingas' ?></h2>
    <?= form_fields('saveCamp', ['id' => $edit ? (int) $edit['id'] : '']) ?>

    <?php
    $campValues = $edit;
    $editingCamp = $posted;
    require __DIR__ . '/partials/camp-fields.php';
    ?>

    <label>Administratorius<select name="administratoriausId" required>
            <option value="">Pasirinkite</option>
            <?php foreach ($admins as $admin): ?>
                <option value="<?= (int) $admin['id'] ?>" <?= selected(
                    $posted ? input('administratoriausId') : $edit['administratoriausId'] ?? '',
                    $admin['id']
                ) ?>><?= h($admin['vardas'] . ' ' . $admin['pavarde'] . ' (' . $admin['prisijungimoVardas'] . ')') ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Išsaugoti kempingą</button>
</form>
