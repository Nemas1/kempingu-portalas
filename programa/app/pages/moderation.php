<?php
require_role('portaloAdministratorius');
$reviews = rows(
    'SELECT a.*, k.pavadinimas, u.prisijungimoVardas FROM atsiliepimai a JOIN rezervacijos r ON
     r.id=a.rezervacijosId JOIN kempingai k ON k.id=r.kempingoId JOIN naudotojai u ON
     u.id=r.klientoId ORDER BY a.id DESC'
);
?>

<h1>Atsiliepimų priežiūra</h1>
<p>Paslėpti atsiliepimai išsaugomi, tačiau nerodomi lankytojams ir neįtraukiami į reitingą.</p>

<?php if (!$reviews): ?>
    <p>Atsiliepimų dar nėra.</p>
<?php endif; ?>

<?php foreach ($reviews as $review): ?>
    <article class="card">
        <h2><?= h($review['pavadinimas']) ?> · <?= (int) $review['ivertinimas'] ?> / 5</h2>
        <p><?= h($review['prisijungimoVardas']) ?> · <?= $review['pasleptas'] ? 'Paslėptas' : 'Viešas' ?></p>
        <p class="text"><?= h($review['komentaras']) ?></p>

        <?php if ($review['pasleptas']): ?>
            <p>Priežastis: <?= h($review['paslepimoPriezastis']) ?></p>
        <?php endif; ?>

        <form method="post">
            <?= form_fields('moderate', [
                'id' => $review['id'],
                'pasleptas' => $review['pasleptas'] ? '0' : '1',
            ]) ?>

            <?php if (!$review['pasleptas']): ?>
                <label>Paslėpimo priežastis
                    <textarea
                        name="paslepimoPriezastis"
                        required
                        maxlength="500"
                    ><?= (int) input('id', '0') === (int) $review['id'] ? field('paslepimoPriezastis') : '' ?></textarea>
                </label>
            <?php endif; ?>

            <button type="submit"><?= $review['pasleptas'] ? 'Vėl rodyti viešai' : 'Paslėpti atsiliepimą' ?></button>
        </form>
    </article>
<?php endforeach; ?>
