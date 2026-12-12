<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use OCP\EventDispatcher\IEventDispatcher;

/**
 * ZM-03 Minimal-Pilot: aggregierter Fehlbedarf pro Team und Planungsmonat.
 *
 * - Soll: PlannedShiftQueryEvent (flzplaner V1) — aktive Schicht-Slots je Team/Monat.
 * - Ist: CapacityQueryEvent (flz_kapazitaet V1) — gemeldete Kapazitätstage je Team.
 * - Teamgröße: PlanerTeamGateway (flzplaner-Katalog). Teams mit weniger als MIN_GROUP_SIZE
 *   Mitgliedern werden unterdrückt (k-Anonymität) und nicht ausgegeben.
 * - Keine Persistenz: jeder Aufruf berechnet neu. Fail-closed: fehlende Provider liefern
 *   leere Teilergebnisse mit entsprechendem Status, nie Rechte.
 */
class HeadcountForecastService {
    public const MIN_GROUP_SIZE = 5;
    private const MAX_RANGE_DAYS = 366;

    public function __construct(
        private IEventDispatcher $events,
        private OrganizationSnapshotGateway $organization,
        private PlanerTeamGateway $teams,
    ) {}

    /**
     * @return array{from:string,to:string,minGroupSize:int,providerStatus:array<string,string>,suppressedTeams:int,rows:list<array{teamCode:string,month:string,members:int,plannedShifts:int,reportedDays:int,gap:int}>}
     */
    public function forecast(string $from, string $to): array {
        $start = $this->day($from, 'from');
        $end = $this->day($to, 'to');
        if ($start > $end) throw new InvalidArgumentException('Der Zeitraum ist invertiert.');
        if ((int)$end->diff($start)->days > self::MAX_RANGE_DAYS) throw new InvalidArgumentException('Der Zeitraum darf höchstens ein Jahr umfassen.');
        // End exklusiv, damit der Abfragetag to vollständig enthalten ist
        $endExclusive = $end->modify('+1 day');

        $snapshot = $this->organization->snapshot();
        $teamCatalog = $this->teams->teamsWithMembers($snapshot['areaKeys']);
        $teamUids = [];
        $teamMembers = [];
        foreach ($teamCatalog['teams'] as $teamCode => $uids) {
            $teamUids[$teamCode] = array_values(array_unique($uids));
            $teamMembers[$teamCode] = count($teamUids[$teamCode]);
        }

        $planned = $this->plannedShifts($start, $endExclusive, array_keys($teamUids));
        $reported = $this->reportedDays($start, $endExclusive, $teamUids);

        $rows = [];
        $suppressed = 0;
        foreach ($planned as $summary) {
            $teamCode = $summary->teamCode();
            $members = $teamMembers[$teamCode] ?? 0;
            if ($members < self::MIN_GROUP_SIZE) {
                $suppressed++;
                continue;
            }
            $plannedShifts = $summary->plannedShifts();
            $reportedDays = $reported[$teamCode . '|' . $summary->month()] ?? 0;
            $rows[] = [
                'teamCode' => $teamCode,
                'month' => $summary->month(),
                'members' => $members,
                'plannedShifts' => $plannedShifts,
                'reportedDays' => $reportedDays,
                'gap' => max(0, $plannedShifts - $reportedDays),
            ];
        }
        usort($rows, static fn(array $a, array $b): int => [$a['teamCode'], $a['month']] <=> [$b['teamCode'], $b['month']]);

        return [
            'from' => $from,
            'to' => $to,
            'minGroupSize' => self::MIN_GROUP_SIZE,
            'providerStatus' => [
                'organization' => (string)$snapshot['status'],
                'flzplaner' => (string)$teamCatalog['status'],
            ],
            'suppressedTeams' => $suppressed,
            'rows' => $rows,
        ];
    }

    /** @return list<object> PlannedShiftSummary-Liste aus dem V1-Event */
    private function plannedShifts(DateTimeImmutable $start, DateTimeImmutable $endExclusive, array $teamCodes): array {
        $class = 'OCA\\FlzPlaner\\PublicApi\\V1\\PlannedShiftQueryEvent';
        if (!class_exists($class) || $teamCodes === []) return [];
        try {
            $event = new $class($start, $endExclusive, $teamCodes);
            $this->events->dispatchTyped($event);

            return $event->summaries();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param array<string,list<string>> $teamMembers
     * @return array<string,int> teamCode|month => Anzahl gemeldeter Kapazitätstage
     */
    private function reportedDays(DateTimeImmutable $start, DateTimeImmutable $endExclusive, array $teamMembers): array {
        $class = 'OCA\\FlzKapazitaet\\PublicApi\\V1\\CapacityQueryEvent';
        $uidToTeam = [];
        $allUids = [];
        foreach ($teamMembers as $teamCode => $uids) {
            foreach ($uids as $uid) {
                $uidToTeam[$uid] = $teamCode;
                $allUids[] = $uid;
            }
        }
        if (!class_exists($class) || $allUids === []) return [];
        try {
            $event = new $class($start, $endExclusive, array_values(array_unique($allUids)));
            $this->events->dispatchTyped($event);
            $days = [];
            foreach ($event->capacities() as $capacity) {
                $teamCode = $uidToTeam[$capacity->employeeUid()] ?? null;
                if ($teamCode === null) continue;
                $days[$teamCode . '|' . substr($capacity->day(), 0, 7) . '|' . $capacity->employeeUid() . '|' . $capacity->day()] = true;
            }
            $counts = [];
            foreach (array_keys($days) as $dayKey) {
                [$teamCode, $month] = explode('|', $dayKey, 3);
                $key = $teamCode . '|' . $month;
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }

            return $counts;
        } catch (\Throwable) {
            return [];
        }
    }

    private function day(string $value, string $label): DateTimeImmutable {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) throw new InvalidArgumentException('Ungültiges Datum für ' . $label . ' (JJJJ-MM-TT erwartet).');
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
        if ($day === false || $day->format('Y-m-d') !== $value) throw new InvalidArgumentException('Ungültiges Datum für ' . $label . '.');

        return $day;
    }
}
