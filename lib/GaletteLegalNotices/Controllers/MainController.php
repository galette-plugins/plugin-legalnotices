<?php

/**
 * This file is part of Galette Legal Notices plugin (https://galette-plugins.github.io/plugin-legalnotices).
 * SPDX-FileCopyrightText: Copyright © 2025-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteLegalNotices\Controllers;

use DI\Attribute\Inject;
use Galette\Core\I18n;
use Galette\Controllers\AbstractPluginController;
use Galette\Controllers\Attributes\Route;
use GaletteLegalNotices\Entity\Pages;
use GaletteLegalNotices\Entity\Settings;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Request;
use Slim\Psr7\Response;

/**
 * Galette Legal Notices main controller
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 * @author Guillaume AGNIERAY <dev@agnieray.net>
 */

class MainController extends AbstractPluginController
{
    /**
     * @var array<string, mixed>
     */
    #[Inject("Plugin Galette Legal Notices")]
    protected array $module_info;

    /**
     * List pages
     *
     * @param ?string $lang Language
     * @param ?string $name Page name
     */
    #[Route(name: 'legalnotices_pages', pattern: '/pages[/{lang}/{name}]')]
    public function listPages(Response $response, ?string $lang = null, ?string $name = null): Response
    {
        $lang ??= $this->preferences->pref_lang;
        $name ??= Pages::DEFAULT_NAME;

        $pages = $this->factory->make(Pages::class);
        //all pages are listed
        $pages->checkUpdate();

        $kept = $this->pullFormValues('legalnotices_page');
        if ($kept !== null) {
            $page = new \ArrayObject($kept);
        } else {
            $page = $pages->getPages($name, $lang);
        }

        // Display page
        $this->view->render(
            $response,
            $this->getTemplate('legalnotices_pages'),
            [
                'page_title'        => _T("Pages content", "legalnotices"),
                'pages'             => $pages,
                'pageslist'         => $pages->getNames($lang),
                'langlist'          => $this->i18n->getList(),
                'cur_lang'          => $lang,
                'cur_lang_name'     => $this->i18n->getNameFromId($lang),
                'cur_name'          => $name,
                'page'              => $page,
                'html_editor'       => true,
                'documentation'     => 'https://galette-plugins.github.io/plugin-legalnotices/' . ($this->i18n->getAbbrev() !== 'en' ? $this->i18n->getAbbrev() : '') . '#pages-content'
            ]
        );
        return $response;
    }

    /**
     * Change page
     */
    #[Route(name: 'legalnotices_page_change', pattern: '/pages/change', methods: 'POST')]
    public function changePage(Request $request, Response $response): Response
    {
        $post = $request->getParsedBody();
        return $response
            ->withStatus(301)
            ->withHeader(
                'Location',
                $this->routeparser->urlFor(
                    'legalnotices_pages',
                    [
                        'lang'  => $post['sel_lang'],
                        'name'   => $post['sel_page']
                    ]
                )
            );
    }

    /**
     * Edit page
     */
    #[Route(name: 'legalnotices_page_edit', pattern: '/pages', methods: 'POST')]
    public function editPage(Request $request, Response $response): Response
    {
        $post = $request->getParsedBody();
        $pages = $this->factory->make(Pages::class);
        $invalid_url = false;
        $errors_detected = [];

        $cur_name = (string)($post['cur_name'] ?? '');
        $cur_lang = (string)($post['cur_lang'] ?? '');
        $body = (string)($post['page_body'] ?? '');
        $url = trim((string)($post['external_url'] ?? ''));

        //only known pages, in known languages
        if (!in_array($cur_name, Pages::NAMES, strict: true) || !array_key_exists($cur_lang, $this->i18n->getArrayList())) {
            throw new HttpNotFoundException($request);
        }

        $page = $pages->getPages($cur_name, $cur_lang);

        if ($url != '' && !isValidWebUrl($url)) {
            $invalid_url = true;
            $errors_detected[] = preg_replace(
                '(%s)',
                $page['label'],
                _T('Invalid external URL. The "%s" page has not been modified.', "legalnotices")
            );
        } else {
            $stored = $pages->storePageContent(
                name: $cur_name,
                lang: $cur_lang,
                body: $body,
                url: $url
            );

            if ($stored) {
                $this->flash->addMessage(
                    'success_detected',
                    preg_replace(
                        '(%s)',
                        $page['label'],
                        _T('The "%s" page has been successfully modified.', "legalnotices")
                    )
                );
            } else {
                $errors_detected[] = preg_replace(
                    '(%s)',
                    $page['label'],
                    _T('An SQL error has occurred while storing the "%s" page. Please try again, and contact the administrator if the problem persists.', "legalnotices")
                );
            }
        }

        if (!empty($errors_detected)) {
            $this->keepFormValues('legalnotices_page', [
                'name' => $cur_name,
                'lang' => $cur_lang,
                'body' => $body,
                'url' => $url,
                'label' => $post['cur_label'],
                'invalid_url' => $invalid_url,
            ]);

            foreach ($errors_detected as $error) {
                $this->flash->addMessage(
                    'error_detected',
                    $error
                );
            }
        }

        return $response
            ->withStatus(301)
            ->withHeader(
                'Location',
                $this->routeparser->urlFor(
                    'legalnotices_pages',
                    [
                        'lang'  => $cur_lang,
                        'name'   => $cur_name
                    ]
                )
            );
    }

    /**
     * View page
     *
     * @param string|null $name One of 'legal-information', 'terms-of-service' or 'privacy-policy'
     */
    #[Route(name: 'legalnotices_page', pattern: '/{name:legal-information|terms-of-service|privacy-policy}', requiresAuth: false)]
    public function viewPage(Request $request, Response $response, I18n $i18n, ?string $name = null): Response
    {
        $lang = $i18n->getID();
        $login = $this->login;
        $pages = $this->factory->make(Pages::class);
        $plugin_settings = new Settings($this->zdb);
        $translated = true;

        $page = $pages->getPages($name, $lang);

        // Get fallback language if page is not translated
        $lang = $plugin_settings->getFallbackLanguage();
        if (!$pages->isTranslated((int)$page['id']) && $page['lang'] != $lang) {
            $translated = false;
            $page = $pages->getPages($name, $lang);
        }

        $last_update = new \DateTime($page['last_update']);

        $params = [
            'name'          => $page['name'],
            'page_title'    => $page['label'],
            'body'          => $pages->getBody(),
            'last_update'   => $last_update->format(_T('Y-m-d')),
            'translated'    => $translated
        ];

        if (!$login->isLogged()) {
            $params['is_public'] = true;
        }

        // Prevent page access if not enabled in settings
        if (!$plugin_settings->isPageEnabled($page['name'])) {
            throw new HttpNotFoundException($request);
        }

        // Redirect to external url if one is set; not permanently, it can change
        if ($page['url'] != '') {
            return $response
                ->withStatus(302)
                ->withHeader('Location', $page['url']);
        }

        // Display page
        $this->view->render(
            $response,
            $this->getTemplate('legalnotices_page'),
            $params
        );
        return $response;
    }

    /**
     * Settings
     */
    #[Route(name: 'legalnotices_settings', pattern: '/settings')]
    public function settings(Response $response): Response
    {
        $plugin_settings = new Settings($this->zdb);
        $settings_fields = $plugin_settings->getFieldsNames();
        $settings = $this->pullFormValues('legalnotices_settings');

        if ($settings === null) {
            $settings = [];
            foreach ($settings_fields as $fieldname) {
                $settings[$fieldname] = $plugin_settings->$fieldname;
            }
        }

        $params = [
            'page_title' => _T("Legal Notices settings", "legalnotices"),
            'settings' => $settings,
            'langlist' => $this->i18n->getList(),
            'documentation' => 'https://galette-plugins.github.io/plugin-legalnotices/' . ($this->i18n->getAbbrev() !== 'en' ? $this->i18n->getAbbrev() : '') . '#settings'
        ];

        // Display page
        $this->view->render(
            $response,
            $this->getTemplate('legalnotices_settings'),
            $params
        );
        return $response;
    }

    /**
     * Store Settings
     */
    #[Route(name: 'legalnotices_store_settings', pattern: '/settings', methods: 'POST')]
    public function storeSettings(Request $request, Response $response): Response
    {
        $post = $request->getParsedBody();
        $plugin_settings = new Settings($this->zdb);
        $errors_detected = [];

        if ($this->accessControl->can('legalnotices:configure')) {
            $plugin_settings->check($post);
            $stored = $plugin_settings->store();
            if ($stored) {
                $this->flash->addMessage(
                    'success_detected',
                    _T("Legal Notices settings have been saved.", "legalnotices")
                );
            } else {
                $errors_detected[] = _T("An SQL error has occurred while storing Legal Notices settings. Please try again, and contact the administrator if the problem persists.", "legalnotices");
            }
        }

        if ($errors_detected !== []) {
            $this->keepFormValues('legalnotices_settings', $post);
            foreach ($errors_detected as $error) {
                $this->flash->addMessage(
                    'error_detected',
                    $error
                );
            }
        }

        return $response
            ->withStatus(301)
            ->withHeader('Location', $this->routeparser->urlFor('legalnotices_settings'));
    }
}
