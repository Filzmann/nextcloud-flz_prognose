<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Service;

use OCA\FlzPrognose\AppInfo\Application;
use OCA\FlzPrognose\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\FlzPrognose\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert den synthetischen Demo-Content der Personalbedarfsprognose (ein Demokonto
 * und rein synthetische, aggregierte Beispiel-Kennzahlen ohne Personenbezug im app-eigenen
 * AppConfig) und räumt ihn vollständig wieder auf.
 * Vertrag: Die App besitzt keine Datenbank; app-eigene Demo-Daten liegen ausschließlich im
 * eigenen AppConfig (Keys demo_metrics/demo_content_active). Bestehende fremde Konten und
 * read-only LDAP-Gruppen werden vom Provisioning-Preflight vor jeder Änderung abgewiesen.
 * Zukunftsplan-Regel (ZM-03): Demo-Kennzahlen sind synthetische Beispiel-Aggregate (k >= 5)
 * ohne Personenbezug — keine Leistungs-/Vermittlungsscores, Rankings, Blacklists, Diagnosen,
 * individuellen Ausfallprognosen oder automatischen Personalentscheidungen.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf app-eigene
 * Daten und die über die gemeinsame Suite-Demokonto-Registry registrierten Demokonten;
 * setActive() setzt nur den app-eigenen AppConfig-Status.
 */
final class PrognoseDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'flz-prognose-demo';
    public const DEMO_ACCOUNT_UID = 'flz-demo-prognose-eb';
    // Reale Rollengruppe statt Demo-Gruppe, damit sie produktiv weiterverwendet wird.
    public const DEMO_GROUP = 'EB';
    private const ACTIVE_KEY = 'demo_content_active';
    private const METRICS_KEY = 'demo_metrics';

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /**
     * @return array{accounts:array{createdUsers:int,reusedUsers:int,createdGroups:int},metricRows:int}
     */
    public function install(): array {
        $accounts = $this->accounts->provision(self::PACK_ID, [
            [
                'uid' => self::DEMO_ACCOUNT_UID,
                'displayName' => 'Demo Planung (Prognose)',
                'groups' => [self::DEMO_GROUP],
            ],
        ]);
        $metrics = $this->demoMetrics();
        $this->config->setValueString(
            Application::APP_ID,
            self::METRICS_KEY,
            json_encode($metrics, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
        $this->setActive(true);
        return ['accounts' => $accounts, 'metricRows' => count($metrics)];
    }

    /**
     * Entfernt die app-eigenen Demo-Kennzahlen und ruft das Cleanup der registrierten
     * Demokonten/Demo-Gruppen des Packs auf. Idempotent; Fremddaten werden weder hier
     * noch im Provisioning-Service angefasst.
     *
     * @return array{deletedMetrics:bool,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $hadMetrics = $this->config->getValueString(Application::APP_ID, self::METRICS_KEY, '') !== '';
        $this->config->deleteKey(Application::APP_ID, self::METRICS_KEY);
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return ['deletedMetrics' => $hadMetrics] + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }

    /**
     * Rein synthetische Beispiel-Kennzahlen (aggregiert, k >= 5, ohne Personenbezug).
     *
     * @return list<array{teamCode:string,month:string,members:int,plannedShifts:int,reportedDays:int,gap:int}>
     */
    private function demoMetrics(): array {
        return [
            ['teamCode' => 'DEMO-TEAM-ALPHA', 'month' => '2027-01', 'members' => 6, 'plannedShifts' => 24, 'reportedDays' => 18, 'gap' => 6],
            ['teamCode' => 'DEMO-TEAM-ALPHA', 'month' => '2027-02', 'members' => 6, 'plannedShifts' => 22, 'reportedDays' => 20, 'gap' => 2],
            ['teamCode' => 'DEMO-TEAM-BETA', 'month' => '2027-01', 'members' => 8, 'plannedShifts' => 30, 'reportedDays' => 25, 'gap' => 5],
        ];
    }
}
