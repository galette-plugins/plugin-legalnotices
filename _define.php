<?php

/**
 * This file is part of Galette Legal Notices plugin (https://galette-plugins.github.io/plugin-legalnotices).
 * SPDX-FileCopyrightText: Copyright © 2025-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

use Galette\Core\Plugins\PluginDefinition;

return new PluginDefinition(
    name: 'Galette Legal Notices',           //Name
    desc: 'Manage legal notices in Galette', //Short description
    author: 'Guillaume AGNIERAY',            //Author
    version: '1.1.0',                        //Version
    compver: '1.4.0',                        //Galette compatible version
    route: 'legalnotices',                   //Routing name and translation domain
    date: '2026-10-08',                      //Release date
    acls: [                                  //Permissions needed
        'legalnotices_settings' => 'legalnotices:configure',
        'legalnotices_store_settings' => 'legalnotices:configure',
        'legalnotices_pages' => 'legalnotices:pages',
        'legalnotices_page_change' => 'legalnotices:pages',
        'legalnotices_page_edit' => 'legalnotices:pages'
    ],
    priority: 9999,                          //Priority
    dbver: 1.00,                             //DB version
    //the archive is named legal-notices, the repository is not
    repository: 'galette-plugins/plugin-legalnotices'
);
