<?php

function owned_dish($id, $supplierId)
{
    $dish = one('SELECT * FROM patiekalai WHERE id=? AND tiekejoId=?', [$id, $supplierId]);
    if (!$dish) {
        http_response_code(403);
        throw new RuntimeException('Šio patiekalo tvarkyti negalite.');
    }
    return $dish;
}

function save_dish()
{
    $account = require_role('maistoTiekejas');
    $id = input('id') === '' ? null : positive_id(input('id'));
    $name = require_text(input('pavadinimas'), 'Patiekalo pavadinimas', 150);
    $price = parse_price(input('kaina'));
    $active = (int) (input('aktyvus') === '1');

    if ($id) {
        owned_dish($id, $account['id']);
        query(
            'UPDATE patiekalai SET pavadinimas=?, kaina=?, aktyvus=? WHERE id=? AND tiekejoId=?',
            [$name, $price, $active, $id, $account['id']]
        );
    } else {
        query(
            'INSERT INTO patiekalai (pavadinimas, kaina, aktyvus, tiekejoId) VALUES (?,?,?,?)',
            [$name, $price, $active, $account['id']]
        );
    }

    flash('Patiekalas išsaugotas.');
    redirect('food');
}
