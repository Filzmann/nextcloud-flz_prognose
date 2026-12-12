<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    class Event { public function __construct() {} }
    interface IEventListener { public function handle(Event $event): void; }
}

namespace OCP\AppFramework {
    class App { public function __construct(string $appId, array $urlParams = []) {} }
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

namespace {
    require_once __DIR__ . '/bootstrap.php';

    use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
    use OCA\FlzPrognose\Privacy\PrognoseProcessingMetadataProvider;
    use OCA\FlzPrognose\Privacy\PrognoseProviderListener;
    use function OCA\LocalBase\Tests\Support\assertSameValue;

    $provider = new PrognoseProcessingMetadataProvider();
    assertSameValue('flz_prognose', $provider->descriptor()->appId(), 'Der Provider muss die eigene App-ID ausweisen.');
    assertSameValue('1.0', $provider->descriptor()->contractVersion(), 'Der Provider-Vertrag muss mit 1.0 ausgezeichnet sein.');

    $catalog = $provider->catalog();
    assertSameValue('flz_prognose', $catalog->appId(), 'Der Katalog muss zur App gehören.');
    assertSameValue(['headcount_forecast_aggregate'], $catalog->processingIds(), 'Der Katalog muss genau die ZM-03-Pilot-Verarbeitung führen.');
    $payload = $catalog->toArray();
    $processing = $payload['processings'][0];
    assertSameValue('PRIVACY-DECISION-REQUIRED', $processing['legal_basis']['status'] ?? '', 'Die Rechtsgrundlage muss als kundenlokale Entscheidung ausgewiesen bleiben.');
    assertSameValue('PRIVACY-DECISION-REQUIRED', $processing['recipients']['status'] ?? '', 'Der Empfängerkreis muss als kundenlokale Entscheidung ausgewiesen bleiben.');
    assertSameValue('not_applicable', $processing['backup']['relevance'], 'Ohne Persistenz ist Backup-Relevanz begründet nicht anwendbar.');
    assertSameValue('forecast_aggregate_ephemeral', $processing['retention']['policy_id'], 'Die ephemere Verarbeitung muss ihre Nicht-Aufbewahrung dokumentieren.');

    // Listener registriert den Provider am V1-Event
    $event = new RegisterProcessingMetadataProvidersEvent();
    (new PrognoseProviderListener($provider))->handle($event);
    assertSameValue(['flz_prognose'], array_keys($event->providers()), 'Der Listener muss den ProcessingMetadataProvider am Registrierungs-Event anmelden.');

    // Application registriert den Listener
    $application = (string)file_get_contents(__DIR__ . '/../lib/AppInfo/Application.php');
    assertSameValue(true, str_contains($application, 'RegisterProcessingMetadataProvidersEvent::class, PrognoseProviderListener::class'), 'Die Application muss den Provider-Listener registrieren.');
}
