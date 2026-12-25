<?php

namespace ChurchCRM\Plugins\Newsletters;

use ChurchCRM\Emails\ComposerEmail;
use ChurchCRM\model\ChurchCRM\GroupQuery;
use ChurchCRM\model\ChurchCRM\Person2group2roleP2g2rQuery;
use ChurchCRM\Service\EmailComposerService;
use ChurchCRM\Utils\InputUtils;

class NewsletterService
{
    private const TARGET_GROUP_NAMES = ['Partner Active', 'Email Active'];

    /**
     * @return array{
     *     missingGroup: ?string,
     *     recipients: list<array{personId: ?int, familyId: ?int, name: string, email: string}>,
     *     skipped: list<array{personId: ?int, familyId: ?int, name: string, reason: string}>
     * }
     */
    public function resolveRecipients(): array
    {
        $memberSets = [];
        foreach (self::TARGET_GROUP_NAMES as $groupName) {
            $matches = GroupQuery::create()->filterByName($groupName)->find();
            $exactMatches = [];
            foreach ($matches as $group) {
                if ($group->getName() === $groupName) {
                    $exactMatches[] = $group;
                }
            }
            if (count($exactMatches) !== 1) {
                return [
                    'missingGroup' => $groupName,
                    'recipients' => [],
                    'skipped' => [],
                ];
            }

            $memberIds = [];
            $memberships = Person2group2roleP2g2rQuery::create()
                ->filterByGroupId((int) $exactMatches[0]->getId())
                ->find();
            foreach ($memberships as $membership) {
                $memberIds[(int) $membership->getPersonId()] = true;
            }
            $memberSets[] = $memberIds;
        }

        $matchingPersonIds = array_keys(array_intersect_key($memberSets[0], $memberSets[1]));
        $resolved = (new EmailComposerService())->resolveRecipients($matchingPersonIds, []);

        return [
            'missingGroup' => null,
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
