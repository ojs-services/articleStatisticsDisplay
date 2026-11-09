<?php
/**
 * @file plugins/generic/articleStatisticsDisplay/index.php
 *
 * Copyright (c) 2026 Kerim Sarıgül
 * Distributed under the GNU GPL v3.
 *
 * @brief Wrapper for Article Statistics Display plugin.
 */

// Explicit require: on a site upgraded from OJS 3.3 the class may have been
// looked up (and cached as missing) before this folder existed.
if (!class_exists('APP\plugins\generic\articleStatisticsDisplay\ArticleStatisticsDisplayPlugin', false)) {
    require_once __DIR__ . '/ArticleStatisticsDisplayPlugin.php';
}

return new \APP\plugins\generic\articleStatisticsDisplay\ArticleStatisticsDisplayPlugin();
