<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\AppInfo;

use OCA\FlzPrognose\Listener\StandaloneNavigationListener;
use OCP\App\IAppManager;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Capabilities\ICapabilitiesManager;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use Throwable;

final class Application extends App implements IBootstrap {
    public const APP_ID = 'flz_prognose';

    public function __construct(array $urlParams = []) {
        require_once dirname(__DIR__,2).'/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void {
        $context->registerService(StandaloneNavigationListener::class, static function ($c): StandaloneNavigationListener {
            try {
                $capabilities = $c->get(ICapabilitiesManager::class);
            } catch (Throwable) {
                $capabilities = null;
            }
            return new StandaloneNavigationListener(
                $c->get(IUserSession::class),
                $c->get(IAppManager::class),
                $c->get(INavigationManager::class),
                $capabilities,
                $c->get(IURLGenerator::class),
                $c->get(IL10N::class),
            );
        });
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);
    }

    public function boot(\OCP\AppFramework\Bootstrap\IBootContext $context): void {}
}
