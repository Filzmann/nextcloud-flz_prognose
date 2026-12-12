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

    $workspaceRoot = dirname(__DIR__, 2);
    spl_autoload_register(static function (string $class) use ($workspaceRoot): void {
        foreach (['OCA\\FlzPlaner\\' => '/flzplaner/lib/', 'OCA\\FlzKapazitaet\\' => '/flz_kapazitaet/lib/'] as $prefix => $dir) {
            if (str_starts_with($class, $prefix)) {
                $file = $workspaceRoot . $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($file)) require_once $file;
                return;
            }
        }
    });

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

    $dispatcher = new ForecastDispatcherFake();
    $dispatcher->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {
        $event->add(new PlannedShiftSummary('team-a', '2026-09', 10));
        $event->add(new PlannedShiftSummary('team-b', '2026-09', 4));
    };
    $dispatcher->handlers[CapacityQueryEvent::class] = static function (CapacityQueryEvent $event): void {
        $event->add(new CapacityInterval('u1', '2026-09-10'));
        $event->add(new CapacityInterval('u1', '2026-09-11'));
        $event->add(new CapacityInterval('u2', '2026-09-10'));
        $event->add(new CapacityInterval('u9', '2026-09-10')); // nicht im Team -> ignoriert
    };

    $teams = new ForecastTeamsFake([
        'team-a' => ['u1', 'u2', 'u3', 'u4', 'u5', 'u6'], // 6 Mitglieder -> angezeigt
        'team-b' => ['u7', 'u8', 'u9'],                   // 3 Mitglieder -> unterdrückt
    ]);
    $service = new HeadcountForecastService($dispatcher, new ForecastOrganizationFake(), $teams);
    $result = $service->forecast('2026-09-01', '2026-09-30');

    assertSameValue('2026-09-01', $result['from'], 'Der Abfragezeitraum muss im Ergebnis gespiegelt werden.');
    assertSameValue(5, $result['minGroupSize'], 'Die Mindestgruppengröße k=5 muss ausgewiesen werden.');
    assertSameValue(1, $result['suppressedTeams'], 'Teams unter k=5 dürfen nicht ausgegeben, aber gezählt werden.');
    assertSameValue([
        ['teamCode' => 'team-a', 'month' => '2026-09', 'members' => 6, 'plannedShifts' => 10, 'reportedDays' => 3, 'gap' => 7],
    ], $result['rows'], 'Nur das Team über k=5 erscheint; Ist zählt eindeutige UID-Tage (u1 zweimal, u2 einmal), Fremd-UIDs entfallen; gap = max(0, soll - ist).');

    // k-Grenze: genau 5 Mitglieder werden angezeigt, 4 nicht
    $teamsBoundary = new ForecastTeamsFake([
        'team-five' => ['a', 'b', 'c', 'd', 'e'],
        'team-four' => ['a', 'b', 'c', 'd'],
    ]);
    $dispatcherBoundary = new ForecastDispatcherFake();
    $dispatcherBoundary->handlers[PlannedShiftQueryEvent::class] = static function (PlannedShiftQueryEvent $event): void {
        $event->add(new PlannedShiftSummary('team-five', '2026-09', 5));
        $event->add(new PlannedShiftSummary('team-four', '2026-09', 5));
    };
    $serviceBoundary = new HeadcountForecastService($dispatcherBoundary, new ForecastOrganizationFake(), $teamsBoundary);
    $resultBoundary = $serviceBoundary->forecast('2026-09-01', '2026-09-30');
    assertSameValue(['team-five'], array_column($resultBoundary['rows'], 'teamCode'), 'k=5 ist die Untergrenze und muss durchlassen, k=4 unterdrücken.');
    assertSameValue(1, $resultBoundary['suppressedTeams'], 'Das 4er-Team wird unterdrückt.');

    // Fail-closed: ohne Provider-Handler bleibt alles leer
    $empty = new HeadcountForecastService(new ForecastDispatcherFake(), new ForecastOrganizationFake(), $teams);
    $emptyResult = $empty->forecast('2026-09-01', '2026-09-30');
    assertSameValue([], $emptyResult['rows'], 'Ohne Provider-Antworten bleibt die Prognose leer (fail-closed).');
    assertSameValue(0, $emptyResult['suppressedTeams'], 'Ohne Soll-Daten gibt es keine Unterdrückung.');

    // Ungültige Eingaben
    foreach ([
        ['2026-9-1', '2026-09-30'],
        ['2026-09-01', '2026-09-31'],
        ['2026-10-01', '2026-09-01'],
        ['2026-01-01', '2027-06-01'],
    ] as [$from, $to]) {
        $thrown = false;
        try { $service->forecast($from, $to); } catch (\InvalidArgumentException) { $thrown = true; }
        assertSameValue(true, $thrown, "Ungültiger Zeitraum {$from}..{$to} muss abgelehnt werden.");
    }
}
