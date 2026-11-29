<?php

function conversation($id, $user)
{
    $thread = one(
        'SELECT p.*, k.pavadinimas, k.administratoriausId FROM pokalbiai p JOIN kempingai k ON
         k.id=p.kempingoId WHERE p.id=?',
        [$id]
    );
    if (!can_access_camp_record($thread, $user)) {
        http_response_code(403);
        throw new RuntimeException('Šio pokalbio peržiūrėti negalite.');
    }
    return $thread;
}

function start_conversation()
{
    $account = require_role('klientas');
    $campId = positive_id(input('campId'));
    if (!one('SELECT id FROM kempingai WHERE id=? AND aktyvus=1', [$campId])) {
        throw new RuntimeException('Kempingas nerastas arba neaktyvus.');
    }
    $subject = require_text(input('tema'), 'Tema', 150);
    $message = require_text(input('tekstas'), 'Žinutė');
    $id = transaction(function () use ($account, $campId, $subject, $message) {
        query('INSERT INTO pokalbiai (klientoId,kempingoId,tema) VALUES (?,?,?)', [
            $account['id'],
            $campId,
            $subject
        ]);
        $id = (int) db()->lastInsertId();
        query('INSERT INTO zinutes (pokalbioId,siuntejoId,tekstas) VALUES (?,?,?)', [
            $id,
            $account['id'],
            $message
        ]);
        return $id;
    });
    flash('Pokalbis sukurtas, žinutė išsiųsta.');
    redirect('messages', ['id' => $id]);
}

function send_message()
{
    $account = require_role('klientas', 'kempingoAdministratorius');
    $id = positive_id(input('id'));
    $message = require_text(input('tekstas'), 'Žinutė');
    transaction(function () use ($account, $id, $message) {
        $thread = conversation($id, $account);
        // Siunčiant žinutę kempingo administratorius negali būti pakeistas.
        one('SELECT id FROM kempingai WHERE id=? FOR UPDATE', [$thread['kempingoId']]);
        conversation($id, $account);
        query('INSERT INTO zinutes (pokalbioId,siuntejoId,tekstas) VALUES (?,?,?)', [
            $id,
            $account['id'],
            $message
        ]);
    });
    flash('Žinutė išsiųsta.');
    redirect('messages', ['id' => $id]);
}
