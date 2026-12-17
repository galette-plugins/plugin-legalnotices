<?php

/**
 * This file is part of Galette Legal Notices plugin (https://galette-plugins.github.io/plugin-legalnotices).
 * SPDX-FileCopyrightText: Copyright © 2025-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteLegalNotices;

use DI\Attribute\Inject;
use Galette\Access\AccessControl;
use Galette\Access\Permission;
use Galette\Core\Authentication;
use Galette\Core\Db;
use Galette\Core\Login;
use Galette\Core\Plugins\MenuProviderInterface;
use Galette\Core\Plugins\PermissionsProviderInterface;
use Galette\Core\Plugins\PublicPagesProviderInterface;
use Galette\Core\GalettePlugin;
use Galette\Core\Preferences;
use GaletteLegalNotices\Entity\Pages;
use GaletteLegalNotices\Entity\Settings;

/**
 * Plugin Galette Legal Notices
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 * @author Guillaume AGNIERAY <dev@agnieray.net>
 */

class PluginGaletteLegalnotices extends GalettePlugin implements
    MenuProviderInterface,
    PublicPagesProviderInterface,
    PermissionsProviderInterface
{
    #[Inject]
    private readonly Db $zdb; //@phpstan-ignore-line injected from DI

    #[Inject]
    private readonly Login $login; //@phpstan-ignore-line injected from DI

    #[Inject]
    private readonly Preferences $preferences; //@phpstan-ignore-line injected from DI

    #[Inject]
    private readonly AccessControl $accessControl; //@phpstan-ignore-line injected from DI

    private ?Settings $settings = null;

    /**
     * Get the permissions the plugin declares
     *
     * @return array<Permission>
     */
    public function getPermissions(): array
    {
        return [
            new Permission(
                name: 'legalnotices:pages',
                label: _T('Edit legal notices pages', 'legalnotices'),
                level: Authentication::ACCESS_STAFF,
                group: false
            ),
            new Permission(
                name: 'legalnotices:configure',
                label: _T('Choose legal notices pages and configure the consent manager', 'legalnotices'),
                level: Authentication::ACCESS_ADMIN,
                group: false
            ),
        ];
    }

    /**
     * Get plugins menus
     *
     * @return array<string, string|array<string,mixed>>
     */
    public function getMenus(): array
    {
        $menus = [];

        if ($this->accessControl->can('legalnotices:pages')) {
            $menus['plugin_legalnotices'] = [
                'title' => _T("Legal Notices", "legalnotices"),
                'icon' => 'balance scale',
                'items' => [
                    [
                        'label' => _T("Pages content", "legalnotices"),
                        'route' => [
                            'name' => 'legalnotices_pages'
                        ]
                    ]
                ]
            ];
        }

        //settings go to the configuration menu, among other plugins ones
        if ($this->accessControl->can('legalnotices:configure')) {
            $menus['configuration'] = [
                'title' => _T("Legal Notices", "legalnotices"),
                'items' => [
                    [
                        'label' => _T("Legal Notices", "legalnotices"),
                        'title' => _T("Legal Notices settings", "legalnotices"),
                        'route' => [
                            'name' => 'legalnotices_settings'
                        ],
                        'keywords' => [_T("Consent Manager", "legalnotices")]
                    ]
                ]
            ];
        }

        return $menus;
    }

    /**
     * Get plugins public menus
     *
     * @return array<int, string|array<string,mixed>>
     */
    public function getPublicMenus(): array
    {
        $settings = $this->getSettings();
        $items = [];
        $children = [];

        if ($settings->enable_legal_information) {
            $children[] = [
                'label' => _T("Legal Information", "legalnotices"),
                'route' => [
                    'name' => 'legalnotices_page',
                    'args' => ['name' => 'legal-information']
                ],
                'icon' => 'balance scale left'
            ];
        }
        if ($settings->enable_terms_of_service) {
            $children[] = [
                'label' => _T("Terms of Service", "legalnotices"),
                'route' => [
                    'name' => 'legalnotices_page',
                    'args' => ['name' => 'terms-of-service']
                ],
                'icon' => 'handshake outline'
            ];
        }
        if ($settings->enable_privacy_policy) {
            $children[] = [
                'label' => _T("Privacy Policy", "legalnotices"),
                'route' => [
                    'name' => 'legalnotices_page',
                    'args' => ['name' => 'privacy-policy']

                ],
                'icon' => 'lock'
            ];
        }

        if ($settings->publicpage_links) {
            if (count($children) > 1) {
                $items[] = [
                    'label' => _T("Legal Notices", "legalnotices"),
                    'icon' => 'balance scale',
                    'children' => $children
                ];
            } else {
                $items = array_merge($items, $children);
            }
        }

        return $items;
    }

    /**
     * Get the public pages the plugin declares
     *
     * @return array<string, array{routes: list<string>, default?: int}>
     */
    public function getPublicPages(): array
    {
        return [
            'notices' => ['routes' => ['legalnotices_page']],
        ];
    }

    /**
     * Get the label of a declared public page
     *
     * @param string $id Page identifier
     */
    public function getPublicPageLabel(string $id): string
    {
        return _T("Legal Notices", "legalnotices");
    }

    /**
     * Get footer links visibility
     */
    public function getLinksVisibility(): bool
    {
        return $this->preferences->showPublicPage($this->login, 'pref_legalnotices_publicpages_visibility_notices');
    }

    /**
     * Get plugin settings
     *
     * @return array<string>
     */
    public function getPluginSettings(): array
    {
        return $this->getSettings()->getSettings();
    }

    /**
     * Get plugin settings, read once
     */
    private function getSettings(): Settings
    {
        return $this->settings ??= new Settings($this->zdb);
    }

    /**
     * Is the plugin fully installed (including database, extra configuration, etc.)?
     */
    public function isInstalled(): bool
    {
        return
            $this->zdb->tableExists(LEGALNOTICES_PREFIX . Pages::TABLE)
            && $this->zdb->tableExists(LEGALNOTICES_PREFIX . Settings::TABLE);
    }
}
