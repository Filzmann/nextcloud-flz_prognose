<?php

declare(strict_types=1);

/**
 * Verhaltens-Test für die SuiteMenuCapability-Consumer-Regel (Fallback-Regel
 * Simon 2026-12-01): eigener Standalone-Eintrag, wenn orgsuite aktiv ist,
 * aber menu_enabled === false ODER die eigene App-ID in menu_apps.flz fehlt.
 * Implementierungsdetails (Vendor-Modul) sind nicht Teil des Vertrags.
 */

namespace OCP\EventDispatcher {
    class Event {}
    interface IEventListener { public function handle(Event $event): void; }
}
namespace OCP\Navigation\Events {
    class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {}
}
namespace OC {
    class CapabilitiesManager {
        public function registerCapability(callable $callable): void {}
        public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; }
    }
}
namespace OCP {
    interface INavigationManager {
        public const TYPE_APPS = 'link';
        public function add(callable $entry): void;
    }
    interface IUser {}
    interface IUserSession { public function getUser(): ?IUser; }
    interface IURLGenerator {
        public function linkToRoute(string $routeName, array $arguments = []): string;
        public function imagePath(string $appName, string $file): string;
    }
    interface IL10N { public function t(string $text, $parameters = []): string; }
}
namespace OCP\App {
    interface IAppManager { public function isEnabledForUser($appId, $user = null); }
}

namespace {
    use OCA\FlzPrognose\Listener\StandaloneNavigationListener;
    use OC\CapabilitiesManager;
    use OCP\App\IAppManager;
    use OCP\IL10N;
    use OCP\INavigationManager;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

    require_once __DIR__ . '/../bootstrap.php';
    require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';

    $makeListener = static function (bool $suiteEnabled, ?array $capabilities): array {
        $user = new class implements IUser {};
        $session = new class($user) implements IUserSession {
            public function __construct(private ?IUser $user) {}
            public function getUser(): ?IUser { return $this->user; }
        };
        $apps = new class implements IAppManager {
            public bool $suiteEnabled = false;
            public function isEnabledForUser($appId, $user = null): bool {
                return $appId === 'orgsuite' && $this->suiteEnabled;
            }
        };
        $apps->suiteEnabled = $suiteEnabled;
        $navigation = new class implements INavigationManager {
            public array $entries = [];
            public function add(callable $entry): void { $this->entries[] = $entry; }
        };
        $url = new class implements IURLGenerator {
            public function linkToRoute(string $routeName, array $arguments = []): string {
                return '/route/' . $routeName;
            }
            public function imagePath(string $appName, string $file): string {
                return '/image/' . $appName . '/' . $file;
            }
        };
        $caps = new class($capabilities) extends CapabilitiesManager {
            public function __construct(private ?array $capabilities) {}
            public function getCapabilities(bool $public = false, bool $initialState = false): array {
                return $this->capabilities ?? [];
            }
        };
        $l10n = new class implements IL10N {
            public function t(string $text, $parameters = []): string { return $text; }
        };
        $listener = new StandaloneNavigationListener($session, $apps, $navigation, $caps, $url, $l10n);
        return [$listener, $navigation];
    };

    // Fall a: OrgSuite nicht aktiv -> eigener Eintrag.
    [$listener, $navigation] = $makeListener(false, null);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 1) {
        throw new RuntimeException('Ohne aktive OrgSuite muss der Standalone-Eintrag registriert werden.');
    }

    // Fall b: OrgSuite aktiv, menu_enabled === false -> eigener Eintrag.
    [$listener, $navigation] = $makeListener(true, ['orgsuite' => ['menu_enabled' => false, 'menu_apps' => ['flz' => ['flz_prognose']]]]);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 1) {
        throw new RuntimeException('menu_enabled === false muss den Standalone-Eintrag registrieren.');
    }

    // Fall c: OrgSuite aktiv, menu_enabled === true, eigene ID in menu_apps.flz -> kein eigener Eintrag.
    [$listener, $navigation] = $makeListener(true, ['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzurlaub', 'flz_prognose']]]]);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if ($navigation->entries !== []) {
        throw new RuntimeException('Eigene ID in menu_apps.flz muss den Standalone-Eintrag unterdrücken.');
    }

    // Fall d: OrgSuite aktiv, menu_enabled === true, eigene ID fehlt in menu_apps.flz -> eigener Eintrag (Fallback).
    [$listener, $navigation] = $makeListener(true, ['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzurlaub']]]]);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if (count($navigation->entries) !== 1) {
        throw new RuntimeException('Fehlt die eigene ID in menu_apps.flz, muss der Standalone-Eintrag als Fallback erscheinen.');
    }

    // Fall e: OrgSuite aktiv, menu_enabled === true, menu_apps komplett fehlend -> kein eigener Eintrag (kanonische Vendor-Regel).
    [$listener, $navigation] = $makeListener(true, ['orgsuite' => ['menu_enabled' => true]]);
    $listener->handle(new LoadAdditionalEntriesEvent());
    if ($navigation->entries !== []) {
        throw new RuntimeException('Ohne menu_apps-Liste darf kein Standalone-Eintrag erscheinen (kanonische Regel).');
    }

    echo "StandaloneNavigationListenerFallbackTest: OK\n";
}
