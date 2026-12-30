<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Service;

use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IUser;

/** Nur Berechtigungen und statische UI-Texte für die OrgSuite-Vorschau. */
final class SuiteViewProvider
{
    public function __construct(
        private PlanningAccessService $access,
        private IGroupManager $groups,
        private IL10N $l10n,
    )
    {
    }

    /** @return array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} */
    public function __invoke(IUser $target, bool $includeControls): array
    {
        $planning = $this->access->hasPlanningRole($target);
        $admin = $this->groups->isAdmin($target->getUID());
        $sections = [];
        if ($planning && $includeControls)
        {
            $sections[] = [
                'label' => $this->l10n->t('Fehlbedarf (aggregiert)'),
                'controls' => [
                    $this->l10n->t('Zeitraum wählen'),
                    $this->l10n->t('Aktualisieren'),
                ],
            ];
        }
        if ($admin && $includeControls)
        {
            $sections[] = ['label' => $this->l10n->t('Demo-Pack'), 'controls' => []];
        }
        return ['visible' => $planning || $admin, 'sections' => $sections, 'complete' => !$admin];
    }
}
