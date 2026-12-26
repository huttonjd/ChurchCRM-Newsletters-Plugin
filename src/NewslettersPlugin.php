<?php

namespace ChurchCRM\Plugins\Newsletters;

use ChurchCRM\Authentication\AuthenticationManager;
use ChurchCRM\Config\Menu\MenuItem;
use ChurchCRM\Plugin\AbstractPlugin;
use ChurchCRM\Plugin\Hook\HookManager;
use ChurchCRM\Plugin\Hooks;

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
        HookManager::addFilter(Hooks::MENU_BUILDING, [$this, 'addNewslettersMenu'], 10);
    }

    public function addNewslettersMenu(array $menus): array
    {
        $currentUser = AuthenticationManager::getCurrentUser();
        if ($currentUser === null || !$currentUser->isEnabledSecurity('bEmailMailto')) {
            return $menus;
        }

        $menu = new MenuItem(gettext('Newsletters'), '', true, 'fa-regular fa-newspaper');
        $menu->addSubMenu(new MenuItem(
            gettext('Send Newsletter'),
            'plugins/newsletters/dashboard',
            true,
            'fa-regular fa-file-lines'
        ));

        if ($currentUser->isAdmin()) {
            $menu->addSubMenu(new MenuItem(
                gettext('Manage Email Templates'),
                'plugins/newsletters/templates',
                true,
                'fa-regular fa-pen-to-square'
            ));
        }

        $menus['Newsletters'] = $menu;

        return $menus;
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function getMenuItems(): array
    {
        return [];
    }
}
