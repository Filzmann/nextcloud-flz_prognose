<?php
script('flz_prognose','shared/l10n');
script('flz_prognose','app');
style('flz_prognose','app');
?>
<main id="flz-prognose-app" aria-labelledby="flz-prognose-title">
  <div class="orgsuite-host" data-orgsuite data-suite="flz" data-current-app="flz_prognose"></div>
  <header>
    <h1 id="flz-prognose-title"><?php p($l->t('Personalbedarfsprognose')); ?></h1>
    <p id="flz-prognose-status" role="status"><?php p($l->t('Pilot – noch keine fachlichen Funktionen.')); ?></p>
  </header>
  <section aria-labelledby="flz-prognose-pilot-title">
    <h2 id="flz-prognose-pilot-title"><?php p($l->t('Pilot (ZM-03)')); ?></h2>
    <p><?php p($l->t('Diese App ist ein Pilot für die Vormerkung ZM-03 im systemweiten Zukunftsplan. Fachliche Funktionen werden erst nach den offenen Entscheidungen in ROADMAP.md umgesetzt.')); ?></p>
  </section>
</main>
