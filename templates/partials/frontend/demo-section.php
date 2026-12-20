<?php

declare(strict_types=1);

/** @var bool $demoActive */
$demoActive = (bool)($demoActive ?? false);
?>
<section id="flz-prognose-demo-section" class="flz-prognose-demo" aria-labelledby="flz-prognose-demo-heading">
    <h2 id="flz-prognose-demo-heading"><?php p($l->t('Demo-Pack')); ?></h2>
    <p><?php p($l->t('Das Demo-Pack legt synthetische Beispiel-Kennzahlen (aggregiert, ohne Personenbezug) und das Demokonto flz-demo-prognose-eb an. Es wird ausschließlich nach ausdrücklicher Bestätigung installiert.')); ?></p>
    <p><?php p($l->t('Fremde Konten, fremde Gruppen und fremde App-Daten bleiben unberührt.')); ?></p>
    <p id="flz-prognose-demo-status" class="flz-prognose-demo-status" role="status" aria-live="polite"><?php p($demoActive ? $l->t('Demo-Pack ist aktiv.') : $l->t('Demo-Pack ist nicht aktiv.')); ?></p>
    <p id="flz-prognose-demo-notice" class="flz-prognose-demo-notice" role="status" aria-live="polite" hidden></p>
    <label class="flz-prognose-demo-confirm" for="flz-prognose-demo-confirm"><input id="flz-prognose-demo-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
    <button id="flz-prognose-demo-install" type="button" class="primary" disabled><?php p($l->t('Prognose-Demo-Pack installieren')); ?></button>
    <label class="flz-prognose-demo-confirm" for="flz-prognose-demo-cleanup-confirm"><input id="flz-prognose-demo-cleanup-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Entfernung der synthetischen Demodaten.')); ?></label>
    <button id="flz-prognose-demo-cleanup" type="button" disabled><?php p($l->t('Prognose-Demo-Pack entfernen')); ?></button>
</section>
