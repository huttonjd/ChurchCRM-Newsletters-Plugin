<?php

namespace ChurchCRM\Plugins\Newsletters;

use ChurchCRM\Plugin\AbstractPlugin;

class NewslettersPlugin extends AbstractPlugin
{
    private static ?NewslettersPlugin $instance = null;

    public function __construct(string $basePath = '')
    {
        parent::__construct($basePath);
        self::$instance = $this;
    }

    public static function getInstance(): ?NewslettersPlugin
    {
        return self::$instance;
    }

    public function getId(): string
    {
        return 'newsletters';
    }

    public function getName(): string
    {
        return 'Newsletters';
    }

    public function getDescription(): string
    {
        return 'Create and queue HTML newsletters for selected group members.';
    }

    public function boot(): void
    {
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function getMenuItems(): array
    {
        return [
            [
                'parent' => 'email',
                'label' => gettext('Newsletters'),
                'url' => 'plugins/newsletters/dashboard',
                'icon' => 'fa-regular fa-newspaper',
                'permission' => 'bEmailMailto',
            ],
            [
                'parent' => 'email',
                'label' => gettext('Manage Email Templates'),
                'url' => 'plugins/newsletters/templates',
                'icon' => 'fa-regular fa-pen-to-square',
                'permission' => 'bAdmin',
            ],
        ];
    }
}
