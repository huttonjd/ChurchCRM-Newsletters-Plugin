<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Plugins\Newsletters\NewsletterService;
use ChurchCRM\Plugins\Newsletters\NewslettersPlugin;
use ChurchCRM\Service\EmailQueueService;
use ChurchCRM\Slim\Middleware\Request\Auth\EmailRoleAuthMiddleware;
use ChurchCRM\Slim\SlimUtils;
use ChurchCRM\Utils\InputUtils;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
use Slim\Views\PhpRenderer;

$plugin = NewslettersPlugin::getInstance();
if ($plugin === null) {
    return;
}

$newsletterService = new NewsletterService();

$app->get('/newsletters/dashboard', function (Request $request, Response $response) use ($newsletterService): Response {
    $renderer = new PhpRenderer(__DIR__ . '/../views/');

    return $renderer->render($response, 'dashboard.php', [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Newsletters'),
        'apiBase' => rtrim(SystemURLs::getRootPath(), '/') . '/plugins/newsletters/api',
    ]);
})->add(EmailRoleAuthMiddleware::class);

$app->group('/newsletters/api', function (RouteCollectorProxy $group) use ($newsletterService): void {
    $group->get('/audience', function (Request $request, Response $response) use ($newsletterService): Response {
        $audience = $newsletterService->resolveRecipients();
        if ($audience['missingGroup'] !== null) {
            return SlimUtils::renderErrorJSON(
                $response,
                sprintf(gettext('Exactly one group named "%s" must exist.'), $audience['missingGroup']),
                [],
                409,
            );
        }

        $skippedCounts = [];
        foreach ($audience['skipped'] as $skipped) {
            $skippedCounts[$skipped['reason']] = ($skippedCounts[$skipped['reason']] ?? 0) + 1;
        }

        return SlimUtils::renderJSON($response, [
            'recipientCount' => count($audience['recipients']),
            'skippedCounts' => $skippedCounts,
        ]);
    });

    $group->post('/preview', function (Request $request, Response $response) use ($newsletterService): Response {
        $input = $request->getParsedBody();
        if (!is_array($input)) {
            return SlimUtils::renderErrorJSON($response, gettext('Invalid newsletter request.'), [], 400);
        }

        $subject = InputUtils::sanitizeText(is_string($input['subject'] ?? null) ? $input['subject'] : '');
        $bodyHtml = $newsletterService->sanitizeBody(is_string($input['bodyHtml'] ?? null) ? $input['bodyHtml'] : '');
        if ($subject === '' || $bodyHtml === '') {
            return SlimUtils::renderErrorJSON($response, gettext('Enter a subject and an HTML message before previewing.'), [], 400);
        }
        if (mb_strlen($subject) > 255 || mb_strlen($bodyHtml) > 100000) {
            return SlimUtils::renderErrorJSON($response, gettext('The subject or message is too long.'), [], 413);
        }

        $audience = $newsletterService->resolveRecipients();
        if ($audience['missingGroup'] !== null) {
            return SlimUtils::renderErrorJSON(
                $response,
                sprintf(gettext('Exactly one group named "%s" must exist.'), $audience['missingGroup']),
                [],
                409,
            );
        }

        return SlimUtils::renderJSON($response, [
            'recipientCount' => count($audience['recipients']),
            'previewHtml' => $newsletterService->renderPreview($subject, $bodyHtml),
        ]);
    });

    $group->post('/send', function (Request $request, Response $response) use ($newsletterService): Response {
        $input = $request->getParsedBody();
        if (!is_array($input) || ($input['confirmed'] ?? false) !== true) {
            return SlimUtils::renderErrorJSON($response, gettext('Confirm the recipient count and preview before queueing.'), [], 400);
        }

        $subject = InputUtils::sanitizeText(is_string($input['subject'] ?? null) ? $input['subject'] : '');
        $bodyHtml = $newsletterService->sanitizeBody(is_string($input['bodyHtml'] ?? null) ? $input['bodyHtml'] : '');
        if ($subject === '' || $bodyHtml === '') {
            return SlimUtils::renderErrorJSON($response, gettext('Enter a subject and an HTML message before queueing.'), [], 400);
        }
        if (mb_strlen($subject) > 255 || mb_strlen($bodyHtml) > 100000) {
            return SlimUtils::renderErrorJSON($response, gettext('The subject or message is too long.'), [], 413);
        }
        if (!SystemConfig::isEmailEnabled()) {
            return SlimUtils::renderErrorJSON($response, gettext('ChurchCRM email sending is disabled.'), [], 503);
        }

        $audience = $newsletterService->resolveRecipients();
        if ($audience['missingGroup'] !== null) {
            return SlimUtils::renderErrorJSON(
                $response,
                sprintf(gettext('Exactly one group named "%s" must exist.'), $audience['missingGroup']),
                [],
                409,
            );
        }
        $recipientCount = count($audience['recipients']);
        if ($recipientCount === 0) {
            return SlimUtils::renderErrorJSON($response, gettext('There are no eligible recipients in both groups.'), [], 400);
        }
        $currentUser = AuthenticationManager::getCurrentUser();
        $batch = (new EmailQueueService())->enqueue(
            $audience['recipients'],
            $subject,
            $newsletterService->renderPreview($subject, $bodyHtml),
            $currentUser !== null ? (int) $currentUser->getId() : null,
        );

        return SlimUtils::renderJSON($response->withStatus(202), [
            'batch' => $batch,
            'queued' => $recipientCount,
        ]);
    });
})->add(EmailRoleAuthMiddleware::class);
