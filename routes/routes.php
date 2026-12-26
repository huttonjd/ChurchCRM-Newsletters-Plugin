<?php

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\dto\SystemConfig;
use ChurchCRM\dto\SystemURLs;
use ChurchCRM\Plugins\Newsletters\NewsletterService;
use ChurchCRM\Plugins\Newsletters\NewslettersPlugin;
use ChurchCRM\Service\EmailQueueService;
use ChurchCRM\Slim\Middleware\Request\Auth\AdminRoleAuthMiddleware;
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
        'sPageTitle' => gettext('Send Newsletter'),
        'apiBase' => rtrim(SystemURLs::getRootPath(), '/') . '/plugins/newsletters/api',
        'templates' => $newsletterService->getTemplates(),
        'defaultTemplateId' => $newsletterService->getDefaultTemplateId(),
    ]);
})->add(EmailRoleAuthMiddleware::class);

$app->get('/newsletters/templates', function (Request $request, Response $response) use ($newsletterService): Response {
    $renderer = new PhpRenderer(__DIR__ . '/../views/');

    return $renderer->render($response, 'templates.php', [
        'sRootPath' => SystemURLs::getRootPath(),
        'sPageTitle' => gettext('Manage Templates'),
        'apiBase' => rtrim(SystemURLs::getRootPath(), '/') . '/plugins/newsletters/api',
        'templates' => $newsletterService->getTemplates(),
    ]);
})->add(AdminRoleAuthMiddleware::class);

$app->get('/newsletters/api/templates', function (Request $request, Response $response) use ($newsletterService): Response {
    return SlimUtils::renderJSON($response, $newsletterService->getTemplates());
})->add(AdminRoleAuthMiddleware::class);

$app->get('/newsletters/api/templates/{id}', function (Request $request, Response $response, array $args) use ($newsletterService): Response {
    try {
        return SlimUtils::renderJSON($response, $newsletterService->getTemplate($args['id']));
    } catch (\InvalidArgumentException $exception) {
        return SlimUtils::renderErrorJSON($response, $exception->getMessage(), [], 404);
    }
})->add(AdminRoleAuthMiddleware::class);

$app->post('/newsletters/api/templates', function (Request $request, Response $response) use ($newsletterService): Response {
    $input = $request->getParsedBody();
    if (!is_array($input)
        || !is_string($input['name'] ?? null)
        || !is_string($input['description'] ?? null)
        || !is_string($input['beforeBody'] ?? null)
        || !is_string($input['afterBody'] ?? null)
    ) {
        return SlimUtils::renderErrorJSON($response, gettext('Enter a template name, description, and both HTML sections.'), [], 400);
    }

    try {
        $template = $newsletterService->createTemplate(
            $input['name'],
            $input['description'],
            $input['beforeBody'],
            $input['afterBody'],
        );
    } catch (\InvalidArgumentException $exception) {
        return SlimUtils::renderErrorJSON($response, $exception->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response->withStatus(201), $template);
})->add(AdminRoleAuthMiddleware::class);

$app->put('/newsletters/api/templates/{id}', function (Request $request, Response $response, array $args) use ($newsletterService): Response {
    if (!$newsletterService->hasTemplate($args['id'])) {
        return SlimUtils::renderErrorJSON($response, gettext('The requested newsletter template does not exist.'), [], 404);
    }

    $input = $request->getParsedBody();
    if (!is_array($input)
        || !is_string($input['name'] ?? null)
        || !is_string($input['description'] ?? null)
        || !is_string($input['beforeBody'] ?? null)
        || !is_string($input['afterBody'] ?? null)
    ) {
        return SlimUtils::renderErrorJSON($response, gettext('Enter a template name, description, and both HTML sections.'), [], 400);
    }

    try {
        $template = $newsletterService->updateTemplate(
            $args['id'],
            $input['name'],
            $input['description'],
            $input['beforeBody'],
            $input['afterBody'],
        );
    } catch (\InvalidArgumentException $exception) {
        return SlimUtils::renderErrorJSON($response, $exception->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response, $template);
})->add(AdminRoleAuthMiddleware::class);

$app->delete('/newsletters/api/templates/{id}', function (Request $request, Response $response, array $args) use ($newsletterService): Response {
    if (!$newsletterService->hasTemplate($args['id'])) {
        return SlimUtils::renderErrorJSON($response, gettext('The requested newsletter template does not exist.'), [], 404);
    }
    $newsletterService->deleteTemplate($args['id']);

    return SlimUtils::renderJSON($response, ['deleted' => true]);
})->add(AdminRoleAuthMiddleware::class);

$app->put('/newsletters/api/templates/{id}/default', function (Request $request, Response $response, array $args) use ($newsletterService): Response {
    if (!$newsletterService->hasTemplate($args['id'])) {
        return SlimUtils::renderErrorJSON($response, gettext('The requested newsletter template does not exist.'), [], 404);
    }

    try {
        $template = $newsletterService->setDefaultTemplate($args['id']);
    } catch (\RuntimeException $exception) {
        return SlimUtils::renderErrorJSON($response, $exception->getMessage(), [], 400);
    } catch (\InvalidArgumentException $exception) {
        return SlimUtils::renderErrorJSON($response, $exception->getMessage(), [], 400);
    }

    return SlimUtils::renderJSON($response, $template);
})->add(AdminRoleAuthMiddleware::class);

$app->group('/newsletters/api', function (RouteCollectorProxy $group) use ($newsletterService): void {
    $group->get('/groups', function (Request $request, Response $response) use ($newsletterService): Response {
        return SlimUtils::renderJSON($response, $newsletterService->getGroups());
    });

    $group->get('/audience', function (Request $request, Response $response) use ($newsletterService): Response {
        $query = $request->getQueryParams();
        $groupIds = is_array($query['groupIds'] ?? null) ? $query['groupIds'] : [];
        $audience = $newsletterService->resolveRecipients($groupIds);
        if ($audience['error'] !== null) {
            return SlimUtils::renderErrorJSON($response, gettext('Select one or more valid groups.'), [], 400);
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
        $templateId = is_string($input['templateId'] ?? null) ? $input['templateId'] : '';
        if ($bodyHtml === '') {
           //return SlimUtils::renderErrorJSON($response, gettext('Enter an HTML message before previewing.'), [], 400);
        }
        if (!$newsletterService->hasTemplate($templateId)) {
            return SlimUtils::renderErrorJSON($response, gettext('Choose a valid email template.'), [], 400);
        }
        if (mb_strlen($subject) > 255 || mb_strlen($bodyHtml) > 100000) {
            return SlimUtils::renderErrorJSON($response, gettext('The subject or message is too long.'), [], 413);
        }

        $groupIds = is_array($input['groupIds'] ?? null) ? $input['groupIds'] : [];
        $audience = $newsletterService->resolveRecipients($groupIds);
        if ($audience['error'] !== null) {
            return SlimUtils::renderErrorJSON($response, gettext('Select one or more valid groups.'), [], 400);
        }

        return SlimUtils::renderJSON($response, [
            'recipientCount' => count($audience['recipients']),
            'previewHtml' => $newsletterService->renderPreview($subject, $bodyHtml, $templateId),
        ]);
    });

    $group->post('/send', function (Request $request, Response $response) use ($newsletterService): Response {
        $input = $request->getParsedBody();
        if (!is_array($input) || ($input['confirmed'] ?? false) !== true) {
            return SlimUtils::renderErrorJSON($response, gettext('Confirm the recipient count and preview before queueing.'), [], 400);
        }

        $subject = InputUtils::sanitizeText(is_string($input['subject'] ?? null) ? $input['subject'] : '');
        $bodyHtml = $newsletterService->sanitizeBody(is_string($input['bodyHtml'] ?? null) ? $input['bodyHtml'] : '');
        $templateId = is_string($input['templateId'] ?? null) ? $input['templateId'] : '';
        if ($subject === '' || $bodyHtml === '') {
            return SlimUtils::renderErrorJSON($response, gettext('Enter a subject and an HTML message before queueing.'), [], 400);
        }
        if (!$newsletterService->hasTemplate($templateId)) {
            return SlimUtils::renderErrorJSON($response, gettext('Choose a valid email template.'), [], 400);
        }
        if (mb_strlen($subject) > 255 || mb_strlen($bodyHtml) > 100000) {
            return SlimUtils::renderErrorJSON($response, gettext('The subject or message is too long.'), [], 413);
        }
        if (!SystemConfig::isEmailEnabled()) {
            return SlimUtils::renderErrorJSON($response, gettext('ChurchCRM email sending is disabled.'), [], 503);
        }

        $groupIds = is_array($input['groupIds'] ?? null) ? $input['groupIds'] : [];
        $audience = $newsletterService->resolveRecipients($groupIds);
        if ($audience['error'] !== null) {
            return SlimUtils::renderErrorJSON($response, gettext('Select one or more valid groups.'), [], 400);
        }
        $recipientCount = count($audience['recipients']);
        if ($recipientCount === 0) {
            return SlimUtils::renderErrorJSON($response, gettext('There are no eligible recipients in all selected groups.'), [], 400);
        }
        if (!is_int($input['previewedRecipientCount'] ?? null) || $input['previewedRecipientCount'] !== $recipientCount) {
            return SlimUtils::renderErrorJSON(
                $response,
                gettext('The recipient count changed. Refresh the preview and confirm again.'),
                [],
                409,
            );
        }
        $currentUser = AuthenticationManager::getCurrentUser();
        $batch = (new EmailQueueService())->enqueue(
            $audience['recipients'],
            $subject,
            $newsletterService->renderPreview($subject, $bodyHtml, $templateId),
            $currentUser !== null ? (int) $currentUser->getId() : null,
        );

        return SlimUtils::renderJSON($response->withStatus(202), [
            'batch' => $batch,
            'queued' => $recipientCount,
        ]);
    });
})->add(EmailRoleAuthMiddleware::class);
