<?php
/**
 * @file plugins/generic/articleStatisticsDisplay/index.php
 *
 * Copyright (c) 2026 Kerim Sarıgül
 * Distributed under the GNU GPL v3.
 *
 * @brief Wrapper for Article Statistics Display plugin.
 *
 * This is the package for OJS 3.3. OJS 3.4 and later have namespaced core
 * classes; there a placeholder loads instead, which says in the plugin list
 * that the other package is needed and can be deleted there.
 */

/*
 * OJS 3.4+ is recognised by PKP\core\PKPApplication, which it loads while
 * booting, before any plugin; OJS 3.3 has no such class. The second argument
 * false is required on OJS 3.3: without it class_exists() asks the
 * autoloaders, and a broad one in another plugin could load a core class a
 * second time.
 */
if (class_exists('PKP\core\PKPApplication', false)) {
    require_once __DIR__ . '/ArticleStatisticsDisplayWrongLine.php';
    return new ArticleStatisticsDisplayPlugin();
}

require_once('ArticleStatisticsDisplayPlugin.inc.php');

return new ArticleStatisticsDisplayPlugin();
