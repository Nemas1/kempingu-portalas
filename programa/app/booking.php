<?php

function validate_booking_dates($start, $end)
{
    $arrival = DateTimeImmutable::createFromFormat('!Y-m-d', $start);
    $departure = DateTimeImmutable::createFromFormat('!Y-m-d', $end);
    if (
        !$arrival ||
        !$departure ||
        $arrival->format('Y-m-d') !== $start ||
        $departure->format('Y-m-d') !== $end ||
        $start < date('Y-m-d') ||
        $end <= $start
    ) {
        throw new RuntimeException(
            'Atvykimo data negali būti praeityje, o išvykimo data turi būti vėlesnė už atvykimo datą.'
        );
    }
    $days = (int) $arrival->diff($departure)->days;
    if ($days > 365) {
        throw new RuntimeException('Vienos rezervacijos trukmė negali viršyti 365 parų.');
    }
    return $days;
}

// Randamas didžiausias vienu metu užimtas kiekis. Išvykimo diena neįtraukiama.
function peak_reserved($serviceId, $start, $end = null)
{
    $sql = "SELECT r.pradziosData, r.pabaigosData, e.kiekis FROM rezervacijos_eilutes e JOIN
            rezervacijos r ON r.id=e.rezervacijosId WHERE e.paslaugosId=? AND r.pabaigosData>? AND
            (r.busena='patvirtinta' OR (r.busena='laukiaAdministratoriaus' AND r.pradziosData>=?))";
    $params = [$serviceId, $start, date('Y-m-d')];
    if ($end !== null) {
        $sql .= ' AND r.pradziosData<?';
        $params[] = $end;
    }
    // Atvykus kiekį pridedame, išvykus tą patį kiekį atimame.
    $events = [];
    foreach (rows($sql, $params) as $booking) {
        $arrival = max($start, $booking['pradziosData']);
        $departure = $end === null ? $booking['pabaigosData'] : min($end, $booking['pabaigosData']);
        $events[$arrival] = ($events[$arrival] ?? 0) + (int) $booking['kiekis'];
        $events[$departure] = ($events[$departure] ?? 0) - (int) $booking['kiekis'];
    }
    ksort($events);
    $occupied = $peak = 0;
    foreach ($events as $change) {
        $occupied += $change;
        $peak = max($peak, $occupied);
    }
    return $peak;
}

function create_booking($user, $campId, $start, $end, $quantities, $wantsFood)
{
    validate_booking_dates($start, $end);
    $chosen = [];
    foreach ($quantities as $key => $value) {
        if (!is_scalar($value) || !preg_match('/^\d{1,6}$/D', (string) $value)) {
            throw new RuntimeException('Paslaugų kiekiai turi būti sveiki neneigiami skaičiai.');
        }
        if ((int) $value > 0) {
            $chosen[positive_id($key)] = (int) $value;
        }
    }
    if (!$chosen) {
        throw new RuntimeException('Pasirinkite bent vieną paslaugą ir jos kiekį.');
    }
    return transaction(function () use ($user, $campId, $start, $end, $chosen, $wantsFood) {
        // Rezervacijų ir paslaugų keitimai užrakina to paties kempingo įrašą.
        $camp = one('SELECT * FROM kempingai WHERE id=? FOR UPDATE', [$campId]);
        if (!$camp || !$camp['aktyvus']) {
            throw new RuntimeException('Kempingas šiuo metu nepriima naujų rezervacijų.');
        }
        $services = array_column(
            rows('SELECT * FROM paslaugos WHERE kempingoId=? AND aktyvi=1', [$campId]),
            null,
            'id'
        );
        foreach ($chosen as $id => $quantity) {
            if (!isset($services[$id])) {
                throw new RuntimeException(
                    'Pasirinkta paslauga nepriklauso kempingui arba yra neaktyvi.'
                );
            }
            $service = $services[$id];
            $free = (int) $service['bendrasKiekis'] - peak_reserved($id, $start, $end);
            if ($quantity > $free) {
                throw new RuntimeException(
                    $service['pavadinimas'] .
                        ': pasirinktam laikotarpiui laisvas kiekis – ' .
                        max(0, $free) .
                        '.'
                );
            }
        }
        query(
            'INSERT INTO rezervacijos
             (klientoId,kempingoId,pradziosData,pabaigosData,pageidaujaMaitinimo)
             VALUES (?,?,?,?,?)',
            [$user['id'], $campId, $start, $end, (int) $wantsFood]
        );
        $id = (int) db()->lastInsertId();
        foreach ($chosen as $serviceId => $quantity) {
            query(
                'INSERT INTO rezervacijos_eilutes (rezervacijosId,paslaugosId,kiekis,parosKaina)
                 VALUES (?,?,?,?)',
                [$id, $serviceId, $quantity, $services[$serviceId]['parosKaina']]
            );
        }
        return $id;
    });
}

function lock_booking($id)
{
    $booking = one('SELECT kempingoId FROM rezervacijos WHERE id=?', [$id]);
    if (!$booking) {
        throw new RuntimeException('Rezervacija nerasta.');
    }
    one('SELECT id FROM kempingai WHERE id=? FOR UPDATE', [$booking['kempingoId']]);
    return one('SELECT * FROM rezervacijos WHERE id=? FOR UPDATE', [$id]);
}

function cancel_booking($user, $id, $reason)
{
    transaction(function () use ($user, $id, $reason) {
        $booking = lock_booking($id);
        booking_access($id, $user);
        if (!can_cancel_booking($booking)) {
            throw new RuntimeException(
                'Galima atšaukti tik dar neprasidėjusią galiojančią rezervaciją.'
            );
        }
        if ($user['role'] === 'kempingoAdministratorius' || $reason !== '') {
            require_text($reason, 'Atšaukimo priežastis', 500);
        }
        query(
            "UPDATE rezervacijos SET busena='atsaukta', atsaukimoData=UTC_TIMESTAMP(),
             atsaukimoPriezastis=? WHERE id=?",
            [$reason ?: null, $id]
        );
    });
}

function approve_booking($account, $id)
{
    transaction(function () use ($account, $id) {
        $booking = lock_booking($id);
        owned_camp((int) $booking['kempingoId'], $account);
        if (booking_state($booking) !== 'laukiaAdministratoriaus') {
            throw new RuntimeException('Patvirtinti galima tik administratoriaus patvirtinimo laukiančią rezervaciją.');
        }
        query("UPDATE rezervacijos SET busena='patvirtinta' WHERE id=?", [$id]);
    });
}

function can_cancel_booking($booking)
{
    $state = booking_state($booking);
    return $state === 'laukiaAdministratoriaus' || (
        $state === 'patvirtinta' &&
        $booking['pradziosData'] > date('Y-m-d')
    );
}

function booking_state($booking)
{
    if ($booking['busena'] === 'laukiaAdministratoriaus' && $booking['pradziosData'] < date('Y-m-d')) {
        return 'nepatvirtintaLaiku';
    }
    return $booking['busena'];
}

function state_label($state)
{
    return [
        'laukiaAdministratoriaus' => 'Laukia kempingo administratoriaus patvirtinimo',
        'patvirtinta' => 'Patvirtinta',
        'nepatvirtintaLaiku' => 'Nepatvirtinta laiku',
        'atsaukta' => 'Atšaukta'
    ][$state] ?? $state;
}

function booking_access($id, $user)
{
    $booking = one(
        'SELECT r.*, k.administratoriausId, k.pavadinimas FROM rezervacijos r JOIN kempingai k ON
         k.id=r.kempingoId WHERE r.id=?',
        [$id]
    );
    if (!can_access_camp_record($booking, $user)) {
        http_response_code(403);
        throw new RuntimeException('Šios rezervacijos peržiūrėti negalite.');
    }
    return $booking;
}

function booking_lines($id)
{
    return rows(
        'SELECT e.*, p.pavadinimas FROM rezervacijos_eilutes e JOIN paslaugos p ON
         p.id=e.paslaugosId WHERE e.rezervacijosId=? ORDER BY e.id',
        [$id]
    );
}

function booking_total($booking, $lines)
{
    $days = (int) new DateTimeImmutable($booking['pradziosData'])->diff(
        new DateTimeImmutable($booking['pabaigosData'])
    )->days;
    $sum = 0;
    foreach ($lines as $line) {
        $sum += $days * (int) $line['kiekis'] * cents($line['parosKaina']);
    }
    return $sum;
}
