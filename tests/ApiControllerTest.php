<?php

declare(strict_types=1);

namespace OCP {
    interface IRequest {}
    interface IUser { public function getUID(): string; }
    interface IUserSession { public function getUser(): ?IUser; }
    interface IGroupManager { public function getUserGroupIds(IUser $user): array; }
}

namespace OCP\AppFramework {
    class App { public function __construct(string $appId, array $urlParams = []) {} }
    class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} }
    final class Http {
        public const STATUS_OK = 200;
        public const STATUS_BAD_REQUEST = 400;
        public const STATUS_FORBIDDEN = 403;
    }
}

namespace OCP\AppFramework\Bootstrap {
    interface IBootContext {}
    interface IBootstrap {
        public function register(IRegistrationContext $context): void;
        public function boot(IBootContext $context): void;
    }
    interface IRegistrationContext {
        public function registerEventListener(string $event, string $listener, int $priority = 0): void;
        public function registerService(string $name, callable $factory, bool $shared = true): void;
        public function registerServiceAlias(string $alias, string $service): void;
        public function registerMiddleware(string $middleware): void;
        public function registerNotifierService(string $notifier): void;
        public function registerCapability(string $capability): void;
    }
}

namespace OCP\AppFramework\Http {
    class Response { public function __construct(private int $status = 200) {} public function getStatus(): int { return $this->status; } }
    class DataResponse extends Response {
        public function __construct(private mixed $data = [], int $status = 200) { parent::__construct($status); }
        public function getData(): mixed { return $this->data; }
    }
}

namespace OCP\AppFramework\Http\Attribute {
    #[\Attribute(\Attribute::TARGET_METHOD)] class NoAdminRequired {}
    #[\Attribute(\Attribute::TARGET_METHOD)] class NoCSRFRequired {}
}

namespace OCP\EventDispatcher {
    class Event { public function __construct() {} }
    interface IEventListener { public function handle(Event $event): void; }
    interface IEventDispatcher { public function dispatchTyped(object $event): void; }
}

namespace OCP\App {
    interface IAppManager { public function getEnabledApps(): array; }
}

namespace {
    require_once __DIR__ . '/bootstrap.php';

    use OCA\FlzPrognose\Controller\ApiController;
    use OCA\FlzPrognose\Service\HeadcountForecastService;
    use OCA\FlzPrognose\Service\InstanceTimezone;
    use OCA\FlzPrognose\Service\OrganizationSnapshotGateway;
    use OCA\FlzPrognose\Service\PlanningAccessService;
    use OCA\FlzPrognose\Service\PlanerTeamGateway;
    use function OCA\LocalBase\Tests\Support\assertSameValue;

    final class ControllerRequestFake implements \OCP\IRequest {}

    final class AccessAllowedFake extends PlanningAccessService {
        public function __construct() {}
        public function assertPlanningRole(): string { return 'planer-1'; }
    }

    final class AccessDeniedFake extends PlanningAccessService {
        public function __construct() {}
        public function assertPlanningRole(): string { throw new \DomainException('Diese Funktion erfordert die Planungsrolle (EB).'); }
    }

    final class ForecastServiceFake extends HeadcountForecastService {
        public function __construct(private array $result, private bool $invalid = false) {}
        public function forecast(string $from, string $to): array {
            if ($this->invalid) throw new \InvalidArgumentException('Ungültiges Datum.');
            $this->result['from'] = $from;
            $this->result['to'] = $to;
            return $this->result;
        }
    }

    final class ControllerTimezoneFake extends InstanceTimezone {
        public function __construct(private string $name) {}
        public function zone(): \DateTimeZone { return new \DateTimeZone($this->name); }
    }

    $payload = [
        'timezone' => 'UTC',
        'rows' => [['teamCode' => 'team-a', 'month' => '2026-09', 'members' => 6, 'plannedShifts' => 10, 'reportedDays' => 3, 'gap' => 7, 'coverage' => 0.3]],
        'suppressedCells' => 0,
        'minGroupSize' => 5,
        'providerStatus' => ['organization' => 'AVAILABLE', 'flzplaner' => 'AVAILABLE', 'flz_kapazitaet' => 'AVAILABLE'],
        'interpretationNotice' => 'Aggregierte Bedarfsprognose ohne Individualbezug: keine Leistungsbewertung, keine Entscheidungsgrundlage für Einzelpersonen.',
    ];

    // Erfolg: 200 mit Daten und Default-Zeitraum (aktueller Monat in der Instanz-Zeitzone, Default UTC)
    $controller = new ApiController(new ControllerRequestFake(), new AccessAllowedFake(), new ForecastServiceFake($payload));
    $response = $controller->forecast('', '');
    assertSameValue(200, $response->getStatus(), 'Mit Planungsrolle muss die Prognose mit 200 antworten.');
    $data = $response->getData();
    assertSameValue('team-a', $data['rows'][0]['teamCode'], 'Die Aggregat-Zeile muss durchgereicht werden.');
    assertSameValue(0.3, $data['rows'][0]['coverage'] ?? null, 'Die Abdeckungsquote muss durchgereicht werden.');
    assertSameValue(true, str_contains((string)$data['interpretationNotice'], 'Individualbezug'), 'Der Fehlinterpretationsschutz-Hinweis muss in der API-Antwort stehen.');
    $monthStart = (new \DateTimeImmutable('today', new \DateTimeZone('UTC')))->format('Y-m-01');
    assertSameValue($monthStart, $data['from'], 'Ohne from/to muss der laufende Monat (Instanz-Zeitzone, hier UTC) als Zeitraum voreingestellt werden.');

    // Default-Zeitraum in der Instanz-Zeitzone (nie Browser-lokal)
    $controllerTz = new ApiController(new ControllerRequestFake(), new AccessAllowedFake(), new ForecastServiceFake($payload), new ControllerTimezoneFake('Europe/Berlin'));
    $responseTz = $controllerTz->forecast('', '');
    $dataTz = $responseTz->getData();
    $berlinMonthStart = (new \DateTimeImmutable('today', new \DateTimeZone('Europe/Berlin')))->format('Y-m-01');
    assertSameValue($berlinMonthStart, $dataTz['from'], 'Der Default-Zeitraum muss in der Instanz-Zeitzone (Europe/Berlin) gebildet werden.');
    assertSameValue((new \DateTimeImmutable('today', new \DateTimeZone('Europe/Berlin')))->format('Y-m-t'), $dataTz['to'], 'Der Default-Zeitraum endet am Monatsletzten der Instanz-Zeitzone.');

    // Verweigert: 403 ohne Planungsrolle
    $denied = new ApiController(new ControllerRequestFake(), new AccessDeniedFake(), new ForecastServiceFake($payload));
    $responseDenied = $denied->forecast('2026-09-01', '2026-09-30');
    assertSameValue(403, $responseDenied->getStatus(), 'Ohne Planungsrolle darf die Prognose nicht ausgeliefert werden (403).');

    // Ungültig: 400 bei ungültigem Zeitraum
    $invalid = new ApiController(new ControllerRequestFake(), new AccessAllowedFake(), new ForecastServiceFake($payload, true));
    $responseInvalid = $invalid->forecast('2026-9-1', '2026-09-30');
    assertSameValue(400, $responseInvalid->getStatus(), 'Ungültige Datumsangaben müssen mit 400 abgelehnt werden.');

    // Route registriert
    $routes = (string)file_get_contents(__DIR__ . '/../appinfo/routes.php');
    assertSameValue(true, str_contains($routes, "'name'=>'api#forecast','url'=>'/api/prognose','verb'=>'GET'"), 'Die Route api#forecast GET /api/prognose muss registriert sein.');
}
