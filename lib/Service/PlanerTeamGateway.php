<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Service;

use OCP\App\IAppManager;
use OCP\Server;
use Throwable;

/**
 * Read-only Gateway zum Team-Katalog des flzplaner (Capability-Vertrag, Klasse existiert nur
 * bei installiertem flzplaner). Liefert je Team die Assistentenliste, aus der ausschließlich
 * die Teamgröße (k-Anonymität) abgeleitet wird — keine Einzelabfragen.
 * Fail-closed: MISSING/INCOMPATIBLE/UNAVAILABLE liefern leere Teamliste.
 */
class PlanerTeamGateway {
    public function __construct(private IAppManager $apps) {}

    /**
     * @param list<string> $bureauKeys
     * @return array{status:string, teams:array<string,list<string>>}
     */
    public function teamsWithMembers(array $bureauKeys): array {
        if (!in_array('flzplaner', $this->apps->getEnabledApps(), true)) {
            return ['status' => 'MISSING', 'teams' => []];
        }
        $class = 'OCA\\FlzPlaner\\PublicApi\\V1\\AcuteShiftCatalogProvider';
        if (!class_exists($class)) {
            return ['status' => 'INCOMPATIBLE', 'teams' => []];
        }
        try {
            $teams = [];
            foreach (Server::get($class)->teamsForBureaux($bureauKeys) as $team) {
                if ($team->contractVersion() !== '1.0') {
                    return ['status' => 'INCOMPATIBLE', 'teams' => []];
                }
                $teams[$team->teamCode()] = array_map(
                    static fn(array $assistant): string => (string)$assistant['uid'],
                    $team->assistants()
                );
            }

            return ['status' => 'AVAILABLE', 'teams' => $teams];
        } catch (Throwable) {
            return ['status' => 'UNAVAILABLE', 'teams' => []];
        }
    }
}
