<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Controller;

use OCA\FlzPrognose\AppInfo\Application;
use OCA\FlzPrognose\Service\HeadcountForecastService;
use OCA\FlzPrognose\Service\InstanceTimezone;
use OCA\FlzPrognose\Service\PlanningAccessService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;

final class ApiController extends Controller {
    public function __construct(
        IRequest $request,
        private PlanningAccessService $access,
        private HeadcountForecastService $forecast,
        private ?InstanceTimezone $timezone = null,
    ) {
        parent::__construct(Application::APP_ID, $request);
    }

    #[NoAdminRequired, NoCSRFRequired]
    public function forecast(string $from = '', string $to = ''): DataResponse {
        if ($from === '' || $to === '') {
            // Default-Zeitraum: laufender Kalendermonat in der Instanz-Zeitzone (nie Browser-lokal)
            $zone = $this->timezone?->zone() ?? new \DateTimeZone('UTC');
            $now = new \DateTimeImmutable('today', $zone);
            $from = $from === '' ? $now->format('Y-m-01') : $from;
            $to = $to === '' ? $now->format('Y-m-t') : $to;
        }
        try {
            $this->access->assertPlanningRole();
            $result = $this->forecast->forecast($from, $to);
        } catch (\DomainException $exception) {
            return new DataResponse(['error' => $exception->getMessage()], Http::STATUS_FORBIDDEN);
        } catch (\InvalidArgumentException $exception) {
            return new DataResponse(['error' => $exception->getMessage()], Http::STATUS_BAD_REQUEST);
        }

        return new DataResponse($result);
    }
}
