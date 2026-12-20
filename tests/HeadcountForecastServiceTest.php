<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    class Event { public function __construct() {} }
    interface IEventListener { public function handle(Event $event): void; }
    interface IEventDispatcher {
        public function dispatchTyped(object $event): void;
    }
}

namespace OCP\App {
    interface IAppManager { public function getEnabledApps(): array; }
}

namespace {
    require_once __DIR__ . '/bootstrap.php';

    use OCA\FlzKapazitaet\PublicApi\V1\CapacityInterval;
    use OCA\FlzKapazitaet\PublicApi\V1\CapacityQueryEvent;
    use OCA\FlzPlaner\PublicApi\V1\PlannedShiftQueryEvent;
    use OCA\FlzPlaner\PublicApi\V1\PlannedShiftSummary;
    use OCA\FlzPrognose\Service\HeadcountForecastService;
    use OCA\FlzPrognose\Service\OrganizationSnapshotGateway;
    use OCA\FlzPrognose\Service\PlanerTeamGateway;
    use function OCA\LocalBase\Tests\Support\assertSameValue;

    final class ForecastDispatcherFake implements \OCP\EventDispatcher\IEventDispatcher {
        /** @var array<string,callable(object):void> */
        public array $handlers = [];

        public function dispatchTyped(object $event): void {
            $handler = $this->handlers[$event::class] ?? null;
            if ($handler !== null) $handler($event);
        }
    }

    final class ForecastOrganizationFake extends OrganizationSnapshotGateway {
        public function __construct() {}
        public function snapshot(): array {
            return ['status' => 'AVAILABLE', 'ebGroup' => 'EB', 'areaKeys' => ['b1']];
        }
    }

    final class ForecastTeamsFake extends PlanerTeamGateway {
        public function __construct(private array $teams) {}
        public function teamsWithMembers(array $bureauKeys): array {
            return ['status' => 'AVAILABLE', 'teams' => $this->teams];
        }
    }

    // Zwei sichtbare Teams + ein k-unterdrücktes Team im selben Monat: die größte
    // sichtbare Zelle (team-a) wird als Restzelle komplementär unterdrückt.
    $dispatcher = new ForecastDispatcherFake();
    $dispatcher->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {
        $event->add(new PlannedShiftSummary('team-a', '2026-09', 10));
        $event->add(new PlannedShiftSummary('team-b', '2026-09', 4));
        $event->add(new PlannedShiftSummary('team-c', '2026-09', 8));
    };
    $dispatcher->handlers[CapacityQueryEvent::class] = static function (CapacityQueryEvent $event): void {
        $event->add(new CapacityInterval('u1', '2026-09-10'));
        $event->add(new CapacityInterval('u1', '2026-09-11'));
        $event->add(new CapacityInterval('u2', '2026-09-10'));
        $event->add(new CapacityInterval('u9', '2026-09-10')); // nicht im sichtbaren Team -> ignoriert
    };

    $teams = new ForecastTeamsFake([
        'team-a' => ['u1', 'u2', 'u3', 'u4', 'u5', 'u6'], // 6 Mitglieder -> wäre sichtbar
        'team-b' => ['u7', 'u8', 'u9'],                   // 3 Mitglieder -> unterdrückt
        'team-c' => ['w1', 'w2', 'w3', 'w4', 'w5', 'w6', 'w7'], // 7 Mitglieder -> sichtbar
    ]);
    $service = new HeadcountForecastService($dispatcher, new ForecastOrganizationFake(), $teams);
    $result = $service->forecast('2026-09-01', '2026-09-30');

    assertSameValue('2026-09-01', $result['from'], 'Der Abfragezeitraum muss im Ergebnis gespiegelt werden.');
    assertSameValue(5, $result['minGroupSize'], 'Die Mindestgruppengröße k=5 muss ausgewiesen werden.');
    assertSameValue('UTC', $result['timezone'], 'Ohne konfigurierte Instanz-Zeitzone ist die fachliche Zeitzone UTC.');
    assertSameValue(2, $result['suppressedCells'], 'k-Zelle (team-b) + Restzelle (team-a) werden gezählt.');
    assertSameValue(['organization' => 'AVAILABLE', 'flzplaner' => 'AVAILABLE', 'flz_kapazitaet' => 'AVAILABLE'], $result['providerStatus'], 'Alle drei Provider-Status müssen ausgewiesen werden.');
    assertSameValue(true, str_contains((string)$result['interpretationNotice'], 'Individualbezug'), 'Jedes Response braucht den Fehlinterpretationsschutz-Hinweis.');
    assertSameValue([
        ['teamCode' => 'team-c', 'month' => '2026-09', 'members' => 7, 'plannedShifts' => 8, 'reportedDays' => 0, 'gap' => 8, 'coverage' => 0.0],
    ], $result['rows'], 'Nur team-c bleibt sichtbar (team-a ist Restzelle, team-b unter k=5); Ist zählt eindeutige UID-Tage des sichtbaren Teams (u9 gehört zu team-b), gap = max(0, soll - ist), coverage = round(ist/soll, 4).');

    // k-Grenze: genau 5 Mitglieder werden angezeigt, 4 nicht (getrennte Monate, damit keine Restzelle greift)
    $teamsBoundary = new ForecastTeamsFake([
        'team-five' => ['a', 'b', 'c', 'd', 'e'],
        'team-four' => ['a', 'b', 'c', 'd'],
    ]);
    $dispatcherBoundary = new ForecastDispatcherFake();
    $dispatcherBoundary->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {
        $event->add(new PlannedShiftSummary('team-five', '2026-09', 5));
        $event->add(new PlannedShiftSummary('team-four', '2026-10', 5));
    };
    $serviceBoundary = new HeadcountForecastService($dispatcherBoundary, new ForecastOrganizationFake(), $teamsBoundary);
    $resultBoundary = $serviceBoundary->forecast('2026-09-01', '2026-10-31');
    assertSameValue(['team-five'], array_column($resultBoundary['rows'], 'teamCode'), 'k=5 ist die Untergrenze und muss durchlassen, k=4 unterdrücken.');
    assertSameValue(1, $resultBoundary['suppressedCells'], 'Das 4er-Team wird unterdrückt.');

    // Fail-closed: ohne Provider-Handler bleibt alles leer
    $empty = new HeadcountForecastService(new ForecastDispatcherFake(), new ForecastOrganizationFake(), $teams);
    $emptyResult = $empty->forecast('2026-09-01', '2026-09-30');
    assertSameValue([], $emptyResult['rows'], 'Ohne Provider-Antworten bleibt die Prognose leer (fail-closed).');
    assertSameValue(0, $emptyResult['suppressedCells'], 'Ohne Soll-Daten gibt es keine Unterdrückung.');
    assertSameValue('AVAILABLE', $emptyResult['providerStatus']['flz_kapazitaet'], 'Provider-Status ist auch ohne Daten verfügbar (fail-closed auf leere Werte, nicht auf Rechte).');

    // Ungültige Eingaben
    foreach ([
        ['2026-9-1', '2026-09-30'],
        ['2026-09-01', '2026-09-31'],
        ['2026-10-01', '2026-09-01'],
        ['2026-01-01', '2027-06-01'],
        ['2027-01-01', '2028-01-02'], // 367 Kalendertage
    ] as [$from, $to]) {
        $thrown = false;
        try { $service->forecast($from, $to); } catch (\InvalidArgumentException) { $thrown = true; }
        assertSameValue(true, $thrown, "Ungültiger Zeitraum {$from}..{$to} muss abgelehnt werden.");
    }
    // 366 Kalendertage inkl. beider Endtage sind erlaubt (Schaltjahr)
    $thrown = false;
    try { $service->forecast('2028-01-01', '2028-12-31'); } catch (\InvalidArgumentException) { $thrown = true; }
    assertSameValue(false, $thrown, 'Ein Schaltjahr (366 Tage) muss als Zeitraum erlaubt sein.');
}
