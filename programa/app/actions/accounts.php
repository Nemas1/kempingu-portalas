<?php

function register_account()
{
    insert_account('klientas');
    flash('Paskyra sukurta. Dabar galite prisijungti.');
    redirect('login');
}

function login_account()
{
    $account = one(
        "SELECT * FROM naudotojai WHERE prisijungimoVardas=? AND busena='aktyvi'",
        [input('prisijungimoVardas')]
    );
    if (
        !$account ||
        !password_verify(input('slaptazodis'), $account['slaptazodzioMaisa'])
    ) {
        throw new RuntimeException(
            'Neteisingas prisijungimo vardas arba slaptažodis, arba paskyra neaktyvi.'
        );
    }
    session_regenerate_id(true);
    $_SESSION['userId'] = $account['id'];
    unset($_SESSION['csrf']);
    flash('Sėkmingai prisijungėte.');
    redirect('home');
}

function logout_account()
{
    $_SESSION = [];
    session_regenerate_id(true);
    flash('Atsijungėte nuo sistemos.');
    redirect('home');
}

function create_user()
{
    require_role('portaloAdministratorius');
    insert_account(input('role'));
    flash('Naudotojo paskyra sukurta.');
    redirect('users');
}

// Abiem registracijos formoms taikomi tie patys duomenų reikalavimai.
function insert_account($role)
{
    if (!isset(USER_ROLES[$role])) {
        throw new RuntimeException('Neteisinga rolė.');
    }
    $name = require_text(input('vardas'), 'Vardas', 80);
    $surname = require_text(input('pavarde'), 'Pavardė', 80);
    $login = input('prisijungimoVardas');
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/D', $login)) {
        throw new RuntimeException(
            'Prisijungimo vardui naudokite 3–50 lotyniškų raidžių, skaitmenų, tašką, brūkšnelį arba pabraukimą.'
        );
    }
    $email = email_address(input('elPastas'));
    valid_password(input('slaptazodis'), input('pakartojimas'));
    if (
        one('SELECT id FROM naudotojai WHERE prisijungimoVardas=? OR elPastas=?', [
            $login,
            $email
        ])
    ) {
        throw new RuntimeException(
            'Toks prisijungimo vardas arba el. paštas jau naudojamas.'
        );
    }
    query(
        'INSERT INTO naudotojai
         (vardas,pavarde,prisijungimoVardas,elPastas,slaptazodzioMaisa,role) VALUES
         (?,?,?,?,?,?)',
        [
            $name,
            $surname,
            $login,
            $email,
            password_hash(input('slaptazodis'), PASSWORD_DEFAULT),
            $role
        ]
    );
}

function change_user_role()
{
    $account = require_role('portaloAdministratorius');
    $id = positive_id(input('id'));
    $role = input('role');
    if (!isset(USER_ROLES[$role])) {
        throw new RuntimeException('Neteisinga rolė.');
    }
    transaction(function () use ($id, $role) {
        rows('SELECT id FROM naudotojai ORDER BY id FOR UPDATE');
        $target = one('SELECT * FROM naudotojai WHERE id=?', [$id]);
        if (!$target) {
            throw new RuntimeException('Naudotojas nerastas.');
        }
        if ($target['role'] === 'maistoTiekejas') {
            throw new RuntimeException('Maisto tiekėjo rolės keisti negalima.');
        }
        if ($role !== $target['role']) {
            require_no_assigned_camps($id);
        }
        if ($target['role'] === 'portaloAdministratorius' && $role !== $target['role']) {
            require_other_portal_admin($id);
        }
        query('UPDATE naudotojai SET role=? WHERE id=?', [$role, $id]);
    });
    flash('Naudotojo rolė pakeista.');
    redirect(
        (int) $account['id'] === $id && $role !== 'portaloAdministratorius'
            ? 'home'
            : 'users'
    );
}

function change_user_status()
{
    $account = require_role('portaloAdministratorius');
    $id = positive_id(input('id'));
    $status = input('busena');
    if (!in_array($status, ['aktyvi', 'blokuota'], true)) {
        throw new RuntimeException('Neteisinga būsena.');
    }
    transaction(function () use ($account, $id, $status) {
        rows('SELECT id FROM naudotojai ORDER BY id FOR UPDATE');
        $target = one('SELECT * FROM naudotojai WHERE id=?', [$id]);
        if (!$target) {
            throw new RuntimeException('Naudotojas nerastas.');
        }
        if ($status === 'blokuota') {
            if ((int) $account['id'] === $id) {
                throw new RuntimeException('Savo paskyros blokuoti negalite.');
            }
            require_no_assigned_camps($id);
            if ($target['role'] === 'portaloAdministratorius') {
                require_other_portal_admin($id);
            }
        }
        query('UPDATE naudotojai SET busena=? WHERE id=?', [$status, $id]);
    });
    flash('Paskyros būsena atnaujinta.');
    redirect('users');
}

function require_no_assigned_camps($id)
{
    if (one('SELECT id FROM kempingai WHERE administratoriausId=? LIMIT 1', [$id])) {
        throw new RuntimeException(
            'Pirmiausia perduokite šio naudotojo kempingus kitam aktyviam administratoriui.'
        );
    }
}

function require_other_portal_admin($id)
{
    if (!one(
        "SELECT id FROM naudotojai WHERE role='portaloAdministratorius' AND busena='aktyvi' AND id<>? LIMIT 1",
        [$id]
    )) {
        throw new RuntimeException('Sistemoje turi likti bent vienas aktyvus portalo administratorius.');
    }
}
