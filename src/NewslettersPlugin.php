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
        HookManager::addFilter(Hooks::MENU_BUILDING, [$this, 'onMenuBuilding']);
    }

    public function onMenuBuilding(array $menus): array
    {
        if (!$this->isEnabled()) {
            return $menus;
        }

        $currentUser = AuthenticationManager::getCurrentUser();
        if ($currentUser === null || !$currentUser->isEnabledSecurity('bEmailMailto')) {
            return $menus;
        }

        $newslettersMenu = new MenuItem(
            gettext('Newsletters'),
            '',
            true,
            'fa-regular fa-newspaper'
        );

        $newslettersMenu->addSubMenu(
            new MenuItem(
                gettext('Send Newsletter'),
                'plugins/newsletters/dashboard',
                true,
                'fa-regular fa-paper-plane'
            )
        );

        if ($currentUser->isAdmin()) {
            $newslettersMenu->addSubMenu(
                new MenuItem(
                    gettext('Manage Templates'),
                    'plugins/newsletters/templates',
                    true,
                    'fa-regular fa-pen-to-square'
                )
            );
        }

        foreach ($menus as $menuKey => $menu) {
            if (strcasecmp((string) $menuKey, 'Email') === 0
                || strcasecmp((string) $menuKey, 'Communication') === 0
            ) {
                $menu->addSubMenu($newslettersMenu);
                break;
            }
        }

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
