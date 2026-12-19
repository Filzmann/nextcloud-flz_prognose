<?php
\OCP\Util::addScript('flz_prognose', 'shared/api-client');
\OCP\Util::addScript('flz_prognose', 'shared/l10n');
\OCP\Util::addScript('flz_prognose', 'shared/app-shell');
\OCP\Util::addScript('flz_prognose', 'shared/components');
script('flz_prognose','app');
style('flz_prognose','app');
?>
<main id="flz-prognose-app" class="flz-app-shell" aria-labelledby="flz-prognose-title">
<?php require __DIR__ . '/partials/frontend/header.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-overview.php'; ?>
<?php require __DIR__ . '/partials/frontend/disclaimer.php'; ?>
<?php if ($isAdmin ?? false): ?>
<?php require __DIR__ . '/partials/frontend/demo-section.php'; ?>
<?php endif; ?>
</main>
