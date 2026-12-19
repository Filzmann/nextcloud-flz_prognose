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
    <div class="flz-table-wrap"><table id="flz-prognose-table" class="flz-table" hidden>
      <caption class="hidden-visually"><?php p($l->t('Aggregierter Fehlbedarf pro Team und Monat')); ?></caption>
      <thead>
        <tr>
          <th scope="col"><?php p($l->t('Team')); ?></th>
          <th scope="col"><?php p($l->t('Monat')); ?></th>
          <th scope="col"><?php p($l->t('Teamgröße')); ?></th>
          <th scope="col"><?php p($l->t('Soll-Schichten')); ?></th>
          <th scope="col"><?php p($l->t('Gemeldete Kapazitätstage')); ?></th>
          <th scope="col"><?php p($l->t('Fehlbedarf')); ?></th>
          <th scope="col"><?php p($l->t('Abdeckungsquote')); ?></th>
        </tr>
      </thead>
      <tbody id="flz-prognose-rows"></tbody>
    </table></div>
    <p id="flz-prognose-empty" hidden><?php p($l->t('Keine aggregierten Daten im gewählten Zeitraum.')); ?></p>
    <p id="flz-prognose-suppressed"></p>
  </section>
