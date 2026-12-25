<?php

namespace ChurchCRM\Plugins\Newsletters;

use ChurchCRM\Emails\ComposerEmail;
use ChurchCRM\model\ChurchCRM\GroupQuery;
use ChurchCRM\model\ChurchCRM\Person2group2roleP2g2rQuery;
use ChurchCRM\Service\EmailComposerService;
use ChurchCRM\Utils\InputUtils;

class NewsletterService
{
    private const DEFAULT_GROUP_NAMES = ['Partner Active', 'Email Active'];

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

    public function renderPreview(string $subject, string $bodyHtml): string
    {
        return (new ComposerEmail(
            'preview@example.test',
            gettext('Newsletter preview'),
            $subject,
            '',
            $bodyHtml,
        ))->getHtml();
    }
}
