<?php

function reserve_services()
{
    $account = require_role('klientas');
    if (!is_array($_POST['kiekis'] ?? null)) {
        throw new RuntimeException('Pasirinkite paslaugas.');
    }
    $food = input('pageidaujaMaitinimo', '0');
    if (!in_array($food, ['0', '1'], true)) {
        throw new RuntimeException('Nurodykite, ar pageidaujate maitinimo.');
    }
    $id = create_booking(
        $account,
        positive_id(input('campId')),
        input('pradziosData'),
        input('pabaigosData'),
        $_POST['kiekis'],
        $food === '1'
    );
    flash('Rezervacija pateikta. Dabar ją peržiūrės kempingo administratorius.');
    redirect('reservations', ['id' => $id]);
}

function cancel_reservation()
{
    $account = require_role('klientas', 'kempingoAdministratorius');
    $id = positive_id(input('id'));
    cancel_booking($account, $id, input('atsaukimoPriezastis'));
    flash('Rezervacija atšaukta.');
    redirect('reservations', ['id' => $id]);
}

function approve_reservation()
{
    $account = require_role('kempingoAdministratorius');
    $id = positive_id(input('id'));
    approve_booking($account, $id);
    flash(send_booking_approved($id)
        ? 'Rezervacija patvirtinta. Klientui išsiųstas pranešimas.'
        : 'Rezervacija patvirtinta. Klientui nepavyko išsiųsti pranešimo.');
    redirect('reservations', ['id' => $id]);
}
