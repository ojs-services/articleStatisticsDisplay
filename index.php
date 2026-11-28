<?php
/**
 * @file plugins/generic/articleStatisticsDisplay/index.php
 *
 * Copyright (c) 2026 Kerim Sarıgül
 * Distributed under the GNU GPL v3.
 *
 * @brief Wrapper for Article Statistics Display plugin.
 *
 * This is the package for OJS 3.4 and 3.5. OJS 3.3 has no namespaced core
 * classes; there a placeholder loads instead, which says in the plugin list
 * that the other package is needed and can be deleted there.
 */

/*
 * OJS 3.4+ loads PKP\core\PKPApplication while booting, before any plugin;
 * OJS 3.3 has no such class. The second argument false keeps class_exists()
 * from asking the autoloaders.
 */
if (!class_exists('PKP\core\PKPApplication', false)) {
    require_once __DIR__ . '/ArticleStatisticsDisplayWrongLine.php';
    return new ArticleStatisticsDisplayPlugin();
}

// Explicit require: on a site upgraded from OJS 3.3 the class may have been
// looked up (and cached as missing) before this folder existed.
if (!class_exists('APP\plugins\generic\articleStatisticsDisplay\ArticleStatisticsDisplayPlugin', false)) {
    require_once __DIR__ . '/ArticleStatisticsDisplayPlugin.php';
}

return new \APP\plugins\generic\articleStatisticsDisplay\ArticleStatisticsDisplayPlugin();
