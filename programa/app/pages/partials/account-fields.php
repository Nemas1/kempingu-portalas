<label>Vardas
    <input name="vardas" value="<?= field('vardas') ?>" required maxlength="80"
        <?= $isRegistration ? 'autocomplete="given-name"' : '' ?>>
</label>
<label>Pavardė
    <input name="pavarde" value="<?= field('pavarde') ?>" required maxlength="80"
        <?= $isRegistration ? 'autocomplete="family-name"' : '' ?>>
</label>
<label>Prisijungimo vardas
    <input name="prisijungimoVardas" value="<?= field('prisijungimoVardas') ?>"
        required minlength="3" maxlength="50" autocomplete="<?= $isRegistration ? 'username' : 'off' ?>">
</label>
<?php if ($isRegistration): ?>
    <p class="muted small">Naudokite lotyniškas raides, skaitmenis, tašką, brūkšnelį arba pabraukimą.</p>
<?php endif; ?>
<label>El. paštas
    <input type="email" name="elPastas" value="<?= field('elPastas') ?>" required maxlength="254"
        <?= $isRegistration ? 'autocomplete="email"' : '' ?>>
</label>
<?php if (!$isRegistration): ?>
    <label>Rolė
        <select name="role">
            <?php foreach (USER_ROLES as $role => $label): ?>
                <option value="<?= h($role) ?>" <?= selected(input('role', 'kempingoAdministratorius'), $role) ?>>
                    <?= h($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
<?php endif; ?>
<label>Slaptažodis (bent 4 ženklai)
    <input type="password" name="slaptazodis" required minlength="4" maxlength="72"
        autocomplete="new-password">
</label>
<label>Pakartokite slaptažodį
    <input type="password" name="pakartojimas" required minlength="4" maxlength="72"
        autocomplete="new-password">
</label>
