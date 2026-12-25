<?php

namespace ChurchCRM\Plugins\Newsletters;

use ChurchCRM\Emails\ComposerEmail;
use ChurchCRM\model\ChurchCRM\GroupQuery;
use ChurchCRM\model\ChurchCRM\Person2group2roleP2g2rQuery;
use ChurchCRM\Service\EmailComposerService;
use ChurchCRM\Utils\InputUtils;

class NewsletterService
{
    private const DEFAULT_GROUP_NAMES = ['Test'];

    private const TEMPLATES = [
        'simple' => [
            'name' => 'Simple',
            'description' => 'Clean layout with just your message.',
            'beforeBody' => '<div>',
            'afterBody' => '</div>',
        ],
        'announcement' => [
            'name' => 'Announcement',
            'description' => 'Adds an announcement heading and divider.',
            'beforeBody' => '<div><h2>Announcement</h2><hr>',
            'afterBody' => '</div>',
        ],
        'newsletter' => [
            'name' => 'Church Newsletter',
            'description' => 'Adds a newsletter heading and closing note.',
            'beforeBody' => '<div><h2>Church Newsletter</h2><hr>',
            'afterBody' => '<hr><p>Thank you for staying connected.</p></div>',
        ],
        'jicnewsletter' => [
            'name' => 'JIC Newsletter',
            'description' => 'Adds a newsletter heading and closing note.',
            'beforeBody' => '<div><h2>JIC Newsletter</h2><hr>',
            'afterBody' => '<hr><p>Thank you for staying connected.</p></div>',
        ],
        'jic2017newsletter' => [
            'name' => 'JIC 2017 Newsletter',
            'description' => 'Adds a JIC 2017 newsletter heading and closing note.',
            'templateDirectory' => 'JIC 2017 Newletter',
            'beforeBodyFile' => 'beforebody.html',
            'afterBodyFile' => 'afterbody.html',
        ],
    ];

    /**
     * @return list<array{id: string, name: string, description: string}>
     */
    public function getTemplates(): array
    {
        $templates = [];
        foreach (self::TEMPLATES as $id => $template) {
            $templates[] = [
                'id' => $id,
                'name' => $template['name'],
                'description' => $template['description'],
            ];
        }

        return $templates;
    }

    public function hasTemplate(string $templateId): bool
    {
        return isset(self::TEMPLATES[$templateId]);
    }

    /**
     * @return array{
     *     groups: list<array{id: int, name: string}>,
     *     defaultSelectedIds: list<int>
     * }
     */
    public function getGroups(): array
    {
        $groups = [];
        $groupsByName = [];
        foreach (GroupQuery::create()->orderByName()->find() as $group) {
            $id = (int) $group->getId();
            $name = (string) $group->getName();
            $groups[] = ['id' => $id, 'name' => $name];
            $groupsByName[$name][] = $id;
        }

        $defaultSelectedIds = [];
        foreach (self::DEFAULT_GROUP_NAMES as $name) {
            if (count($groupsByName[$name] ?? []) === 1) {
                $defaultSelectedIds[] = $groupsByName[$name][0];
            }
        }

        return ['groups' => $groups, 'defaultSelectedIds' => $defaultSelectedIds];
    }

    /**
     * @param array<mixed> $groupIds
     *
     * @return array{
     *     error: ?string,
     *     recipients: list<array{personId: ?int, familyId: ?int, name: string, email: string}>,
     *     skipped: list<array{personId: ?int, familyId: ?int, name: string, reason: string}>
     * }
     */
    public function resolveRecipients(array $groupIds): array
    {
        $groupIds = EmailComposerService::normalizeIds($groupIds);
        if ($groupIds === []) {
            return ['error' => 'no-groups', 'recipients' => [], 'skipped' => []];
        }

        $availableGroupIds = array_column($this->getGroups()['groups'], 'id');
        $invalidGroupIds = array_diff($groupIds, $availableGroupIds);
        if ($invalidGroupIds !== []) {
            return ['error' => 'invalid-groups', 'recipients' => [], 'skipped' => []];
        }

        $memberSets = [];
        foreach ($groupIds as $groupId) {
            $memberIds = [];
            $memberships = Person2group2roleP2g2rQuery::create()
                ->filterByGroupId($groupId)
                ->find();
            foreach ($memberships as $membership) {
                $memberIds[(int) $membership->getPersonId()] = true;
            }
            $memberSets[] = $memberIds;
        }

        $matchingMembers = array_shift($memberSets);
        foreach ($memberSets as $memberSet) {
            $matchingMembers = array_intersect_key($matchingMembers, $memberSet);
        }
        $matchingPersonIds = array_keys($matchingMembers);
        $resolved = (new EmailComposerService())->resolveRecipients($matchingPersonIds, []);

        return [
            'error' => null,
            'recipients' => $resolved['recipients'],
            'skipped' => $resolved['skipped'],
        ];
    }

    public function sanitizeBody(string $body): string
    {
        return InputUtils::sanitizeHTML($body);
    }

    public function renderPreview(string $subject, string $bodyHtml, string $templateId): string
    {
        if (!$this->hasTemplate($templateId)) {
            throw new \InvalidArgumentException('Invalid newsletter template.');
        }

        $template = self::TEMPLATES[$templateId];
        $beforeBody = isset($template['beforeBodyFile'])
            ? $this->readTemplatePart($template['templateDirectory'], $template['beforeBodyFile'])
            : $template['beforeBody'];
        $afterBody = isset($template['afterBodyFile'])
            ? $this->readTemplatePart($template['templateDirectory'], $template['afterBodyFile'])
            : $template['afterBody'];
        $messageHtml = $beforeBody . $this->sanitizeBody($bodyHtml) . $afterBody;

        return (new ComposerEmail(
            'preview@example.test',
            gettext('Newsletter preview'),
            $subject,
            '',
            $messageHtml,
        ))->getHtml();
    }

    private function readTemplatePart(string $directory, string $fileName): string
    {
        $filePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates'
            . DIRECTORY_SEPARATOR . $directory . DIRECTORY_SEPARATOR . $fileName;
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException('A configured newsletter template file is missing or unreadable.');
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \RuntimeException('A configured newsletter template file could not be read.');
        }

        return $content;
    }
}
