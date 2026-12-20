<?php

declare(strict_types=1);

namespace OCA\FlzPrognose\Controller;

use OCA\FlzPrognose\AppInfo\Application;
use OCA\FlzPrognose\Service\PrognoseDemoPackService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IUserSession;

final class PageController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $session,
        private IGroupManager $groups,
        private PrognoseDemoPackService $demoPack,
    ) { parent::__construct(Application::APP_ID, $request); }

    #[NoAdminRequired, NoCSRFRequired]
    public function index(): TemplateResponse {
        // Deny by default: Die Demo-Sektion wird serverseitig nur für Admins gerendert;
        // die Demo-Endpunkte prüfen die Admin-Rolle unabhängig davon erneut serverseitig.
        $user = $this->session->getUser();
        $isAdmin = $user !== null && $this->groups->isAdmin($user->getUID());
        return new TemplateResponse(Application::APP_ID, 'index', [
            'isAdmin' => $isAdmin,
            'demoActive' => $isAdmin ? $this->demoPack->isActive() : false,
        ]);
    }
}
