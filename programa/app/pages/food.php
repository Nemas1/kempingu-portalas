<?php
$account = require_role('maistoTiekejas');
$dishes = rows('SELECT * FROM patiekalai WHERE tiekejoId=? ORDER BY pavadinimas', [$account['id']]);

/*
$visibility = $_GET['aktyvus'] ?? '';
if (!in_array($visibility, ['0', '1'], true)) {
    $visibility = '';
}
$sql = 'SELECT * FROM patiekalai WHERE tiekejoId=?';
$params = [$account['id']];
if ($visibility !== '') {
    $sql .= ' AND aktyvus=?';
    $params[] = (int) $visibility;
}
$dishes = rows($sql . ' ORDER BY pavadinimas', $params);
*/
$edit = isset($_GET['id']) ? owned_dish(positive_id($_GET['id']), $account['id']) : null;
$posted = input('action') === 'saveDish';
?>

<h1>Mano patiekalai</h1>

<?php /* ?>
<form method="get" class="card">
    <input type="hidden" name="page" value="food">
    <label>Rodomi patiekalai
        <select name="aktyvus">
            <option value=""<?= selected($visibility, '') ?>>Visi patiekalai</option>
            <option value="1"<?= selected($visibility, '1') ?>>Rodomi meniu</option>
            <option value="0"<?= selected($visibility, '0') ?>>Nerodomi meniu</option>
        </select>
    </label>
    <button type="submit">Filtruoti</button>
</form>
<?php */ ?>

<?php if (!$dishes): ?>
    <p>Patiekalų sąrašas tuščias.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Patiekalas</th>
                    <th>Kaina</th>
                    <th>Rodomas meniu</th>
                    <th>Veiksmas</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dishes as $dish): ?>
                    <tr>
                        <td><?= h($dish['pavadinimas']) ?></td>
                        <td><?= h(euros(cents($dish['kaina']))) ?></td>
                        <td><?= $dish['aktyvus'] ? 'Taip' : 'Ne' ?></td>
                        <td><a href="<?= h(url('food', ['id' => $dish['id']])) ?>">Redaguoti</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<form method="post" class="card">
    <h2><?= $edit ? 'Redaguoti patiekalą' : 'Naujas patiekalas' ?></h2>
    <?= form_fields('saveDish', ['id' => $edit['id'] ?? '']) ?>
    <label>Pavadinimas
        <input name="pavadinimas" value="<?= field('pavadinimas', $edit['pavadinimas'] ?? '') ?>"
            maxlength="150" required>
    </label>
    <label>Kaina, €
        <input name="kaina" value="<?= field('kaina', $edit['kaina'] ?? '') ?>"
            inputmode="decimal" maxlength="9" required>
    </label>
    <label>
        <input type="checkbox" name="aktyvus" value="1"
            <?= checked($posted ? input('aktyvus') === '1' : ($edit['aktyvus'] ?? true)) ?>>
        Rodyti meniu
    </label>
    <button type="submit">Išsaugoti patiekalą</button>
    <?php if ($edit): ?>
        <a href="<?= h(url('food')) ?>">Pridėti naują patiekalą</a>
    <?php endif; ?>
</form>
