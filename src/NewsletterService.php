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
    private const TEMPLATE_METADATA_FILE = 'template.json';
    private const BEFORE_BODY_FILE = 'beforebody.html';
    private const AFTER_BODY_FILE = 'afterbody.html';
    private const MAX_TEMPLATE_PART_BYTES = 100000;
    private const TEMPLATE_ID_PATTERN = '/^[a-z0-9][a-z0-9-]{0,63}$/';

    /**
     * @return list<array{id: string, name: string, description: string, isDefault: bool}>
     */
    public function getTemplates(): array
    {
        return array_map(
            static fn (array $template): array => [
                'id' => $template['id'],
                'name' => $template['name'],
                'description' => $template['description'],
                'isDefault' => $template['isDefault'],
            ],
            $this->loadTemplates(),
        );
    }

    public function getDefaultTemplateId(): string
    {
        $templates = $this->loadTemplates();
        foreach ($templates as $template) {
            if ($template['isDefault']) {
                return $template['id'];
            }
        }
        foreach ($templates as $template) {
            if ($template['id'] === 'newsletter') {
                return $template['id'];
            }
        }

        if ($templates !== []) {
            return $templates[0]['id'];
        }

        throw new \RuntimeException('No newsletter templates are available.');
    }

    public function setDefaultTemplate(string $templateId): array
    {
        $template = $this->findTemplate($templateId);
        foreach ($this->loadTemplates() as $candidate) {
            $isDefault = $candidate['id'] === $templateId;
            if ($candidate['isDefault'] === $isDefault) {
                continue;
            }
            $metadata = [
                'id' => $candidate['id'],
                'name' => $candidate['name'],
                'description' => $candidate['description'],
                'isDefault' => $isDefault,
            ];
            $this->writeTemplateMetadata($candidate['directory'], $metadata);
        }

        return [
            'id' => $template['id'],
            'name' => $template['name'],
            'description' => $template['description'],
            'isDefault' => true,
        ];
    }

    public function hasTemplate(string $templateId): bool
    {
        foreach ($this->loadTemplates() as $template) {
            if ($template['id'] === $templateId) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{id: string, name: string, description: string, beforeBody: string, afterBody: string}
     */
    public function getTemplate(string $templateId): array
    {
        $template = $this->findTemplate($templateId);

        return [
            'id' => $template['id'],
            'name' => $template['name'],
            'description' => $template['description'],
            'isDefault' => $template['isDefault'],
            'beforeBody' => $this->readTemplatePart($template['directory'], self::BEFORE_BODY_FILE),
            'afterBody' => $this->readTemplatePart($template['directory'], self::AFTER_BODY_FILE),
        ];
    }

    /**
     * @return array{id: string, name: string, description: string}
     */
    public function createTemplate(string $name, string $description, string $beforeBody, string $afterBody): array
    {
        $data = $this->validateTemplateData($name, $description, $beforeBody, $afterBody);
        $id = 'custom-' . bin2hex(random_bytes(8));
        $directory = $this->getTemplatesDirectory() . DIRECTORY_SEPARATOR . $id;
        if (!mkdir($directory, 0750)) {
            throw new \RuntimeException('The new newsletter template directory could not be created.');
        }

        $template = ['id' => $id] + $data + ['isDefault' => false];
        $this->writeTemplatePart($directory, self::BEFORE_BODY_FILE, $beforeBody);
        $this->writeTemplatePart($directory, self::AFTER_BODY_FILE, $afterBody);
        $this->writeTemplateMetadata($directory, $template);

        return ['id' => $id, 'name' => $data['name'], 'description' => $data['description'], 'isDefault' => false];
    }

    /**
     * @return array{id: string, name: string, description: string}
     */
    public function updateTemplate(string $templateId, string $name, string $description, string $beforeBody, string $afterBody): array
    {
        $existing = $this->findTemplate($templateId);
        $data = $this->validateTemplateData($name, $description, $beforeBody, $afterBody);
        $template = ['id' => $templateId] + $data + ['isDefault' => $existing['isDefault']];

        $this->writeTemplatePart($existing['directory'], self::BEFORE_BODY_FILE, $beforeBody);
        $this->writeTemplatePart($existing['directory'], self::AFTER_BODY_FILE, $afterBody);
        $this->writeTemplateMetadata($existing['directory'], $template);

        return [
            'id' => $templateId,
            'name' => $data['name'],
            'description' => $data['description'],
            'isDefault' => $existing['isDefault'],
        ];
    }

    public function deleteTemplate(string $templateId): void
    {
        $template = $this->findTemplate($templateId);
        $wasDefault = $template['isDefault'];
        $fileNames = [self::TEMPLATE_METADATA_FILE, self::BEFORE_BODY_FILE, self::AFTER_BODY_FILE];
        $directoryEntries = scandir($template['directory']);
        if ($directoryEntries === false) {
            throw new \RuntimeException('The newsletter template directory could not be inspected.');
        }
        $entries = array_diff($directoryEntries, ['.', '..']);
        if (array_diff($entries, $fileNames) !== []) {
            throw new \RuntimeException('The newsletter template directory contains unexpected files.');
        }
        foreach ($fileNames as $fileName) {
            $filePath = $template['directory'] . DIRECTORY_SEPARATOR . $fileName;
            if (is_link($filePath)) {
                throw new \RuntimeException('Newsletter template files cannot be symbolic links.');
            }
        }
        foreach ($fileNames as $fileName) {
            $filePath = $template['directory'] . DIRECTORY_SEPARATOR . $fileName;
            if (file_exists($filePath) && !unlink($filePath)) {
                throw new \RuntimeException('The newsletter template files could not be deleted.');
            }
        }
        if (!rmdir($template['directory'])) {
            throw new \RuntimeException('The newsletter template directory is not empty or could not be removed.');
        }
        if ($wasDefault) {
            $remainingTemplates = $this->loadTemplates();
            if ($remainingTemplates !== []) {
                $this->setDefaultTemplate($this->getDefaultTemplateId());
            }
        }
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
        $template = $this->getTemplate($templateId);
        $messageHtml = $template['beforeBody'] . $this->sanitizeBody($bodyHtml) . $template['afterBody'];

        return (new ComposerEmail(
            'preview@example.test',
            gettext('Newsletter preview'),
            $subject,
            '',
            $messageHtml,
        ))->getHtml();
    }

    /**
     * @return list<array{id: string, name: string, description: string, isDefault: bool, directory: string}>
     */
    private function loadTemplates(): array
    {
        $templates = [];
        $seenIds = [];
        foreach (new \DirectoryIterator($this->getTemplatesDirectory()) as $entry) {
            if ($entry->isDot() || !$entry->isDir()) {
                continue;
            }
            if ($entry->isLink()) {
                throw new \RuntimeException('Newsletter template directories cannot be symbolic links.');
            }

            $metadataPath = $entry->getPathname() . DIRECTORY_SEPARATOR . self::TEMPLATE_METADATA_FILE;
            if (!is_file($metadataPath)) {
                continue;
            }
            if (is_link($metadataPath) || !is_readable($metadataPath)) {
                throw new \RuntimeException('A newsletter template manifest is missing or unreadable.');
            }

            $metadataJson = file_get_contents($metadataPath);
            if ($metadataJson === false) {
                throw new \RuntimeException('A newsletter template manifest could not be read.');
            }
            $metadata = json_decode($metadataJson, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($metadata)
                || !is_string($metadata['id'] ?? null)
                || !preg_match(self::TEMPLATE_ID_PATTERN, $metadata['id'])
                || !is_string($metadata['name'] ?? null)
                || trim($metadata['name']) === ''
                || mb_strlen($metadata['name']) > 100
                || !is_string($metadata['description'] ?? null)
                || mb_strlen($metadata['description']) > 500
            ) {
                throw new \RuntimeException('A newsletter template manifest is invalid.');
            }
            if (isset($seenIds[$metadata['id']])) {
                throw new \RuntimeException('Newsletter template IDs must be unique.');
            }
            $seenIds[$metadata['id']] = true;
            $templates[] = [
                'id' => $metadata['id'],
                'name' => $metadata['name'],
                'description' => $metadata['description'],
                'isDefault' => ($metadata['isDefault'] ?? false) === true,
                'directory' => $entry->getPathname(),
            ];
        }

        usort($templates, static fn (array $left, array $right): int => strcasecmp($left['name'], $right['name']));

        return $templates;
    }

    /**
     * @return array{id: string, name: string, description: string, isDefault: bool, directory: string}
     */
    private function findTemplate(string $templateId): array
    {
        foreach ($this->loadTemplates() as $template) {
            if ($template['id'] === $templateId) {
                return $template;
            }
        }

        throw new \InvalidArgumentException('The requested newsletter template does not exist.');
    }

    /**
     * @return array{name: string, description: string}
     */
    private function validateTemplateData(string $name, string $description, string $beforeBody, string $afterBody): array
    {
        $name = trim($name);
        $description = trim($description);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new \InvalidArgumentException('Template names must be between 1 and 100 characters.');
        }
        if (mb_strlen($description) > 500) {
            throw new \InvalidArgumentException('Template descriptions cannot exceed 500 characters.');
        }
        if (strlen($beforeBody) > self::MAX_TEMPLATE_PART_BYTES || strlen($afterBody) > self::MAX_TEMPLATE_PART_BYTES) {
            throw new \InvalidArgumentException('Each template section must be 100 KB or smaller.');
        }

        return ['name' => $name, 'description' => $description];
    }

    private function getTemplatesDirectory(): string
    {
        $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'templates';
        $pluginRoot = realpath(dirname(__DIR__));
        $realDirectory = realpath($directory);
        $expectedDirectory = $pluginRoot !== false
            ? $pluginRoot . DIRECTORY_SEPARATOR . 'templates'
            : false;
        $matchesExpectedPath = $realDirectory !== false
            && $expectedDirectory !== false
            && (DIRECTORY_SEPARATOR === '\\'
                ? strcasecmp($realDirectory, $expectedDirectory) === 0
                : $realDirectory === $expectedDirectory);
        if (!$matchesExpectedPath || !is_dir($directory) || !is_readable($directory)) {
            throw new \RuntimeException('The newsletter templates directory is missing or unreadable.');
        }

        return $directory;
    }

    private function readTemplatePart(string $directory, string $fileName): string
    {
        $filePath = $directory . DIRECTORY_SEPARATOR . $fileName;
        if (is_link($filePath) || !is_file($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException('A configured newsletter template file is missing or unreadable.');
        }

        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new \RuntimeException('A configured newsletter template file could not be read.');
        }

        return $content;
    }

    private function writeTemplatePart(string $directory, string $fileName, string $content): void
    {
        $filePath = $directory . DIRECTORY_SEPARATOR . $fileName;
        if (is_link($filePath) || (file_exists($filePath) && !is_file($filePath))) {
            throw new \RuntimeException('Newsletter template files cannot be symbolic links or special files.');
        }
        $written = file_put_contents($filePath, $content, LOCK_EX);
        if ($written !== strlen($content)) {
            throw new \RuntimeException('A newsletter template file could not be saved.');
        }
    }

    /**
     * @param array{id: string, name: string, description: string, isDefault: bool} $template
     */
    private function writeTemplateMetadata(string $directory, array $template): void
    {
        $metadata = json_encode($template, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $metadataPath = $directory . DIRECTORY_SEPARATOR . self::TEMPLATE_METADATA_FILE;
        if (is_link($metadataPath) || (file_exists($metadataPath) && !is_file($metadataPath))) {
            throw new \RuntimeException('The newsletter template manifest cannot be a symbolic link or special file.');
        }
        $written = file_put_contents($metadataPath, $metadata, LOCK_EX);
        if ($written !== strlen($metadata)) {
            throw new \RuntimeException('The newsletter template manifest could not be saved.');
        }
    }
}
