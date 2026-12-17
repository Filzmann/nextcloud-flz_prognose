<?php
script('flz_prognose','shared/l10n');
script('flz_prognose','app');
style('flz_prognose','app');
?>
<main id="flz-prognose-app" aria-labelledby="flz-prognose-title">
  <div class="orgsuite-host" data-orgsuite data-suite="flz" data-current-app="flz_prognose"></div>
  <header>
    <h1 id="flz-prognose-title"><?php p($l->t('Personalbedarfsprognose')); ?></h1>
    <p id="flz-prognose-status" role="status"><?php p($l->t('Pilot ZM-03 – aggregierter Fehlbedarf pro Team und Monat (k >= 5).')); ?></p>
  </header>
  <section aria-labelledby="flz-prognose-pilot-title">
    <h2 id="flz-prognose-pilot-title"><?php p($l->t('Fehlbedarf (aggregiert)')); ?></h2>
    <form id="flz-prognose-range" aria-label="<?php p($l->t('Zeitraum wählen')); ?>">
      <label for="flz-prognose-from"><?php p($l->t('Von')); ?></label>
      <input type="date" id="flz-prognose-from" name="from" required>
      <label for="flz-prognose-to"><?php p($l->t('Bis')); ?></label>
      <input type="date" id="flz-prognose-to" name="to" required>
      <button type="submit" id="flz-prognose-refresh"><?php p($l->t('Aktualisieren')); ?></button>
    </form>
    <p id="flz-prognose-provider-status"></p>
    <table id="flz-prognose-table" hidden>
      <caption class="hidden-visually"><?php p($l->t('Aggregierter Fehlbedarf pro Team und Monat')); ?></caption>
      <thead>
        <tr>
          <th scope="col"><?php p($l->t('Team')); ?></th>
          <th scope="col"><?php p($l->t('Monat')); ?></th>
          <th scope="col"><?php p($l->t('Teamgröße')); ?></th>
          <th scope="col"><?php p($l->t('Soll-Schichten')); ?></th>
          <th scope="col"><?php p($l->t('Gemeldete Kapazitätstage')); ?></th>
          <th scope="col"><?php p($l->t('Fehlbedarf')); ?></th>
        </tr>
      </thead>
      <tbody id="flz-prognose-rows"></tbody>
    </table>
    <p id="flz-prognose-empty" hidden><?php p($l->t('Keine aggregierten Daten im gewählten Zeitraum.')); ?></p>
    <p id="flz-prognose-suppressed"></p>
  </section>
</main>
