<?php
require_role('portaloAdministratorius');
$accounts = rows('SELECT * FROM naudotojai ORDER BY id');

/*
$sort = $_GET['sort'] ?? '';
if (!in_array($sort, ['name', 'username'], true)) {
    $sort = '';
}

$orderBy = match ($sort) {
    'name' => ' ORDER BY vardas, pavarde, id',
    'username' => ' ORDER BY prisijungimoVardas',
    default => '',
};

$accounts = rows('SELECT * FROM naudotojai' . $orderBy);
*/
?>

<h1>Naudotojų valdymas</h1>
<p>Paskyros blokuojamos išsaugant jų istoriją. Prieš blokuodami kempingo administratorių perduokite
    visus jo kempingus kitam administratoriui.</p>
<?php /* ?>
<form method="get" class="card">
    <input type="hidden" name="page" value="users">
    <label>Rikiavimas
        <select name="sort">
            <option value=""<?= selected($sort, '') ?>>Be rikiavimo</option>
            <option value="name"<?= selected($sort, 'name') ?>>Pagal vardą</option>
            <option value="username"<?= selected($sort, 'username') ?>>Pagal prisijungimo vardą</option>
        </select>
    </label>
    <button type="submit">Rikiuoti</button>
</form>
<?php */ ?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Naudotojas</th>
                <th>El. paštas</th>
                <th>Rolė</th>
                <th>Būsena</th>
                <th>Veiksmas</th>
            </tr>
        </thead>
        <tbody>

            <?php foreach ($accounts as $item): ?>
                <tr>
                    <td><?= h($item['vardas'] . ' ' . $item['pavarde']) ?>
                        <br>
                        <small><?= h($item['prisijungimoVardas']) ?></small>
                    </td>
                    <td><?= h($item['elPastas']) ?></td>
                    <td>
                        <?php if ($item['role'] === 'maistoTiekejas'): ?>
                            <?= h(role_label($item['role'])) ?>
                        <?php else: ?>
                            <form method="post" class="user-role">
                                <?= form_fields('userRole', ['id' => $item['id']]) ?>
                                <select name="role" aria-label="Naudotojo rolė">
                                    <?php foreach (array_keys(USER_ROLES) as $role): ?>
                                        <option
                                            value="<?= h($role) ?>"
                                            <?= selected($item['role'], $role) ?>
                                        ><?= h(role_label($role)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Keisti rolę</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    <td><?= $item['busena'] === 'aktyvi' ? 'Aktyvi' : 'Blokuota' ?></td>
                    <td>

                        <?php if ((int) $item['id'] !== (int) $currentUser['id']): ?>
                            <form method="post">
                                <?= form_fields('userStatus', [
                                    'id' => $item['id'],
                                    'busena' => $item['busena'] === 'aktyvi' ? 'blokuota' : 'aktyvi',
                                ]) ?>
                                <button type="submit"><?= $item['busena'] === 'aktyvi' ? 'Blokuoti' : 'Aktyvinti' ?></button>
                            </form>
                        <?php else: ?>
                            Jūsų paskyra
                        <?php endif; ?>

                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<form method="post" class="card">
    <?= form_fields('createUser') ?>
    <h2>Sukurti naudotoją ir priskirti rolę</h2>
    <?php
    $isRegistration = false;
    require __DIR__ . '/partials/account-fields.php';
    ?>
    <button type="submit">Sukurti paskyrą</button>
</form>
