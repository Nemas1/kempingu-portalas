<?php
$fields = [
    'pavadinimas' => ['Pavadinimas', 150, 'text'],
    'adresas' => ['Adresas', 200, 'text'],
    'miestas' => ['Miestas', 100, 'text'],
    'kontaktinisElPastas' => ['Kontaktinis el. paštas', 254, 'email'],
    'telefonas' => ['Telefonas', 30, 'text']
];
?>

<?php foreach ($fields as $key => [$label, $length, $type]): ?>
    <label><?= h($label) ?>
        <input name="<?= h($key) ?>" type="<?= h($type) ?>" required maxlength="<?= $length ?>"
            value="<?= h($editingCamp ? input($key) : ($campValues[$key] ?? '')) ?>">
    </label>
<?php endforeach; ?>

<label>Aprašymas
    <textarea name="aprasymas" maxlength="5000" required
    ><?= h($editingCamp ? input('aprasymas') : ($campValues['aprasymas'] ?? '')) ?></textarea>
</label>
<label>
    <input type="checkbox" name="aktyvus" value="1"
        <?= checked($editingCamp ? input('aktyvus') === '1' : ($campValues['aktyvus'] ?? true)) ?>>
    Kempingas aktyvus
</label>
