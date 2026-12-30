<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\AppInfo;

use OCA\FlzPrognose\Listener\SuiteViewProviderListener;
use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;

use OCA\FlzPrognose\Listener\DemoContentStateChangedListener;
use OCA\FlzPrognose\Listener\StandaloneNavigationListener;
use OCA\FlzPrognose\Privacy\PrognoseProviderListener;
use OCA\FlzPrognose\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

final class Application extends App implements IBootstrap {
    public const APP_ID = 'flz_prognose';

    public function __construct(array $urlParams = []) { require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php'; parent::__construct(self::APP_ID, $urlParams); }

    public function register(IRegistrationContext $context): void
    {
        $context->registerEventListener(RegisterSuiteViewProvidersEvent::class, SuiteViewProviderListener::class);
        $context->registerCapability(\OCA\FlzPrognose\Capability\ProductFamilyCapability::class);
        $context->registerService(StandaloneNavigationListener::class, static function ($c): StandaloneNavigationListener {
            try {
                $capabilities = $c->get(\OC\CapabilitiesManager::class);
            } catch (\Throwable) {
                $capabilities = null;
            }
            return new StandaloneNavigationListener(
                $c->get(\OCP\IUserSession::class),
                $c->get(\OCP\App\IAppManager::class),
                $c->get(\OCP\INavigationManager::class),
                $capabilities,
                $c->get(\OCP\IURLGenerator::class),
                $c->get(\OCP\IL10N::class),
            );
        });
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);
        $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, PrognoseProviderListener::class);
        $context->registerEventListener(DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class);
    }

    public function boot(\OCP\AppFramework\Bootstrap\IBootContext $context): void {}
}
