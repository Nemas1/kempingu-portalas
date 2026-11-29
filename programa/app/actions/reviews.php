<?php

function submit_review()
{
    $account = require_role('klientas');
    $id = positive_id(input('id'));
    $rating = input('ivertinimas');
    if (!preg_match('/^[1-5]$/D', $rating)) {
        throw new RuntimeException('Įvertinimas turi būti sveikas skaičius nuo 1 iki 5.');
    }
    $comment = require_text(input('komentaras'), 'Komentaras');
    $campId = transaction(function () use ($account, $id, $rating, $comment) {
        $booking = one('SELECT * FROM rezervacijos WHERE id=? FOR UPDATE', [$id]);
        if (
            !$booking ||
            (int) $booking['klientoId'] !== (int) $account['id'] ||
            $booking['busena'] !== 'patvirtinta' ||
            $booking['pabaigosData'] > date('Y-m-d')
        ) {
            throw new RuntimeException(
                'Vertinti galima tik savo patvirtintą ir jau pasibaigusią rezervaciją.'
            );
        }
        if (one('SELECT id FROM atsiliepimai WHERE rezervacijosId=?', [$id])) {
            throw new RuntimeException('Šiai rezervacijai jau pateikėte atsiliepimą.');
        }
        query(
            'INSERT INTO atsiliepimai (rezervacijosId,ivertinimas,komentaras) VALUES (?,?,?)',
            [$id, $rating, $comment]
        );
        return $booking['kempingoId'];
    });
    flash('Atsiliepimas išsaugotas. Kempingo reitingas atnaujintas.');
    redirect('camp', ['id' => $campId]);
}

function moderate_review()
{
    require_role('portaloAdministratorius');
    $id = positive_id(input('id'));
    $hidden = input('pasleptas') === '1';
    $reason = $hidden
        ? require_text(input('paslepimoPriezastis'), 'Paslėpimo priežastis', 500)
        : null;
    if (!one('SELECT id FROM atsiliepimai WHERE id=?', [$id])) {
        throw new RuntimeException('Atsiliepimas nerastas.');
    }
    query('UPDATE atsiliepimai SET pasleptas=?, paslepimoPriezastis=? WHERE id=?', [
        (int) $hidden,
        $reason,
        $id
    ]);
    flash(
        $hidden
            ? 'Atsiliepimas paslėptas ir neįtraukiamas į reitingą.'
            : 'Atsiliepimas vėl viešas.'
    );
    redirect('moderation');
}
