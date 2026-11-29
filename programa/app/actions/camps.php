<?php

function save_camp()
{
    $account = require_role('kempingoAdministratorius', 'portaloAdministratorius');
    $id = input('id') === '' ? null : positive_id(input('id'));
    $name = require_text(input('pavadinimas'), 'Pavadinimas', 150);
    $description = require_text(input('aprasymas'), 'Aprašymas', 5000);
    $address = require_text(input('adresas'), 'Adresas', 200);
    $city = require_text(input('miestas'), 'Miestas', 100);
    $email = email_address(input('kontaktinisElPastas'));
    $phone = require_text(input('telefonas'), 'Telefonas', 30);
    if (!preg_match('/^[+0-9 ()-]{5,30}$/D', $phone)) {
        throw new RuntimeException('Neteisingas telefono numeris.');
    }
    $active = isset($_POST['aktyvus']) ? 1 : 0;
    $values = [$name, $description, $address, $city, $email, $phone, $active];
    transaction(function () use ($account, $id, $values) {
        if ($account['role'] === 'portaloAdministratorius') {
            rows('SELECT id FROM naudotojai ORDER BY id FOR UPDATE');
            $adminId = positive_id(input('administratoriausId'));
            if (
                !one(
                    "SELECT id FROM naudotojai WHERE id=? AND role='kempingoAdministratorius' AND
                     busena='aktyvi'",
                    [$adminId]
                )
            ) {
                throw new RuntimeException('Pasirinkite aktyvų kempingo administratorių.');
            }
            if ($id && !one('SELECT id FROM kempingai WHERE id=? FOR UPDATE', [$id])) {
                throw new RuntimeException('Kempingas nerastas.');
            }
        } else {
            if (!$id) {
                throw new RuntimeException('Kurti kempingą gali tik portalo administratorius.');
            }
            $camp = owned_camp($id, $account, true);
            $adminId = $camp['administratoriausId'];
        }
        $values[] = $adminId;
        if ($id) {
            query(
                'UPDATE kempingai SET
                 pavadinimas=?,aprasymas=?,adresas=?,miestas=?,kontaktinisElPastas=?,telefonas=?,aktyvus=?,administratoriausId=?
                 WHERE id=?',
                array_merge($values, [$id])
            );
        } else {
            query(
                'INSERT INTO kempingai
                 (pavadinimas,aprasymas,adresas,miestas,kontaktinisElPastas,telefonas,aktyvus,administratoriausId)
                 VALUES (?,?,?,?,?,?,?,?)',
                $values
            );
        }
    });
    flash('Kempingo duomenys išsaugoti.');
    redirect(
        $account['role'] === 'portaloAdministratorius' ? 'camps' : 'manage',
        $account['role'] === 'portaloAdministratorius' ? [] : ['id' => $id]
    );
}

function save_service()
{
    $account = require_role('kempingoAdministratorius');
    $campId = positive_id(input('campId'));
    $id = input('id') === '' ? null : positive_id(input('id'));
    $name = require_text(input('pavadinimas'), 'Pavadinimas', 150);
    $description = require_text(input('aprasymas'), 'Aprašymas', 2000);
    $price = parse_price(input('parosKaina'));
    $quantity = input('bendrasKiekis');
    if (!ctype_digit($quantity) || (int) $quantity < 1 || (int) $quantity > 100000) {
        throw new RuntimeException('Bendras kiekis turi būti nuo 1 iki 100000.');
    }
    $type = positive_id(input('tipoId'));
    if (!one('SELECT id FROM paslaugu_tipai WHERE id=?', [$type])) {
        throw new RuntimeException('Paslaugos tipas nerastas.');
    }
    $active = isset($_POST['aktyvi']) ? 1 : 0;
    $values = [$name, $description, $price, $quantity, $type, $active];
    transaction(function () use ($account, $campId, $id, $quantity, $values) {
        owned_camp($campId, $account, true);
        if ($id) {
            if (!one('SELECT id FROM paslaugos WHERE id=? AND kempingoId=?', [$id, $campId])) {
                throw new RuntimeException('Paslauga nepriklauso šiam kempingui.');
            }
            $minimum = peak_reserved($id, date('Y-m-d'));
            if ((int) $quantity < $minimum) {
                throw new RuntimeException(
                    'Kiekio sumažinti negalima: galiojančioms rezervacijoms reikia bent ' .
                        $minimum .
                        ' vienetų.'
                );
            }
            query(
                'UPDATE paslaugos SET
                 pavadinimas=?,aprasymas=?,parosKaina=?,bendrasKiekis=?,tipoId=?,aktyvi=? WHERE
                 id=?',
                [...$values, $id]
            );
        } else {
            query(
                'INSERT INTO paslaugos
                 (kempingoId,pavadinimas,aprasymas,parosKaina,bendrasKiekis,tipoId,aktyvi) VALUES
                 (?,?,?,?,?,?,?)',
                [$campId, ...$values]
            );
        }
    });
    flash('Paslauga išsaugota. Ankstesnių rezervacijų kainos nepasikeitė.');
    redirect('manage', ['id' => $campId]);
}
