<?php

function send_booking_approved($id)
{
    try {
        require_once dirname(__DIR__) . '/vendor/autoload.php';
        $booking = one(
            'SELECT r.*, u.elPastas, u.vardas, k.pavadinimas FROM rezervacijos r JOIN naudotojai u
             ON u.id=r.klientoId JOIN kempingai k ON k.id=r.kempingoId WHERE r.id=?',
            [$id]
        );
        $link =
            rtrim(getenv('APP_URL') ?: 'http://localhost:8080', '/') .
            url('reservations', ['id' => $id]);
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = getenv('SMTP_HOST') ?: 'mailpit';
        $mail->Port = (int) (getenv('SMTP_PORT') ?: 1025);
        $mail->Timeout = 10;
        $mail->CharSet = 'UTF-8';
        $mail->SMTPAuth = (getenv('SMTP_USER') ?: '') !== '';
        $mail->Username = getenv('SMTP_USER') ?: '';
        $mail->Password = getenv('SMTP_PASSWORD') ?: '';
        $mail->SMTPSecure = getenv('SMTP_SECURITY') ?: '';
        $mail->SMTPAutoTLS = $mail->SMTPSecure !== '';
        $mail->setFrom(getenv('MAIL_FROM') ?: 'portalas@example.lt', 'Kempingų portalas');
        $mail->addAddress($booking['elPastas']);
        $mail->Subject = 'Rezervacija patvirtinta #' . $id;
        $mail->Body =
            "Sveiki, {$booking['vardas']}!\n\n" .
            "Kempingo administratorius patvirtino jūsų rezervaciją #{$id}.\n\n" .
            "Kempingas: {$booking['pavadinimas']}\n" .
            "Laikotarpis: {$booking['pradziosData']} – {$booking['pabaigosData']}\n" .
            "Maitinimas: " . ($booking['pageidaujaMaitinimo'] ? "pageidaujamas\n" : "nepageidaujamas\n") .
            'Paslaugų suma: ' . euros(booking_total($booking, booking_lines($id))) .
            "\n\nRezervaciją galite peržiūrėti prisijungę prie savo paskyros:\n" . $link;
        $mail->send();
        return true;
    } catch (Throwable $error) {
        error_log('Nepavyko išsiųsti rezervacijos #' . $id . ' pranešimo klientui.');
        return false;
    }
}
