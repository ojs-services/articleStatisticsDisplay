<?php
/**
 * @file plugins/generic/articleStatisticsDisplay/ArticleStatisticsDisplayPlugin.inc.php
 *
 * Copyright (c) 2026 Kerim Sarıgül
 * Distributed under the GNU GPL v3.
 *
 * @class ArticleStatisticsDisplayPlugin
 * @brief Plugin to display article view and galley download statistics
 */

import('lib.pkp.classes.plugins.GenericPlugin');

class ArticleStatisticsDisplayPlugin extends GenericPlugin {

    /** @var bool Flag to prevent duplicate rendering on article page */
    private $_articleStatsRendered = false;

    /** @var array submission id => abstract views (prefetched) */
    private $_abstractViews = array();

    /** @var array submission file id => downloads (prefetched) */
    private $_fileDownloads = array();

    /** @var array submission ids already looked up */
    private $_fetchedSubmissions = array();

    /** @var bool Whether the issue table of contents was prefetched */
    private $_tocPrefetched = false;

    /** @var string|null Thousands separator for the current locale */
    private $_groupingSeparator = null;

    /** @var bool Theme-matching ("plain") badge look instead of the colourful one */
    private $_plain = false;

    /** This plugin's locale keys start with this */
    const LOCALE_PREFIX = 'plugins.generic.articleStatisticsDisplay.';

    /** @var bool The English fallback was registered in this request already */
    private static $_englishFallbackRegistered = false;

    /**
     * @copydoc Plugin::register()
     */
    public function register($category, $path, $mainContextId = null) {
        if (!parent::register($category, $path, $mainContextId)) {
            return false;
        }

        // Before the "enabled" check: the plugin list shows the name and the
        // description of a plugin that is switched off as well.
        $this->_registerEnglishFallback();

        if ($this->getEnabled($mainContextId)) {
            // Add custom CSS
            HookRegistry::register('TemplateManager::display', array($this, 'addCustomStyles'));

            // Hook for article summary in issue TOC and homepage
            HookRegistry::register('Templates::Issue::Issue::Article', array($this, 'displayArticleSummaryStats'));

            // Hook for article detail page
            // We'll inject via a hidden div and use JS to move it to the right position
            HookRegistry::register('Templates::Article::Main', array($this, 'displayArticleMainStats'));

            // Add positioning JavaScript
            HookRegistry::register('TemplateManager::display', array($this, 'addPositioningScript'));
        }

        return true;
    }

    /**
     * English fallback for this plugin's own texts: in a language the plugin
     * has no file for (or a key missing from a file it has) OJS 3.3 would
     * show "##key##". OJS calls this hook only for a key it did not find;
     * the hook answers only keys with this plugin's prefix, from the English
     * file read directly. The file is not registered for the language, so
     * OJS's and other plugins' texts are never touched.
     */
    private function _registerEnglishFallback() {
        if (self::$_englishFallbackRegistered) return; // the plugin may be set up more than once in a request
        self::$_englishFallbackRegistered = true;
        $this->_refreshLocaleCache();
        $englishPath = $this->getPluginPath() . '/locale/en_US/locale.po';
        HookRegistry::register('PKPLocale::translate', function ($hookName, $args) use ($englishPath) {
            $key = (string) $args[0];
            $locale = (string) $args[2];
            $value =& $args[4];
            if ($locale === 'en_US' || strpos($key, self::LOCALE_PREFIX) !== 0) return false;
            static $english = null;
            if ($english === null) {
                import('lib.pkp.classes.i18n.LocaleFile');
                $english = new LocaleFile('en_US', $englishPath);
            }
            $text = $english->isValid() ? $english->translate($key, (array) $args[1]) : null;
            if ($text === null) return false; // not in English either: stays ##key##
            $value = $text;
            return true;
        });
    }

    /**
     * OJS 3.3 keeps a compiled copy of each locale file (cache/fc-locale-
     * <md5 of its path>.php) and rebuilds it only when the file is newer
     * than the copy. Files from a package carry the time the package was
     * built: a copy written after that would keep the previous version's
     * texts after an upgrade, new texts would show as ##key## and the
     * English fallback (same copy) could not help. A signature of this
     * plugin's locale files (size and time) is kept; when it changes, only
     * their compiled copies are removed.
     */
    private function _refreshLocaleCache() {
        $dir = $this->getPluginPath() . '/locale';
        $files = array();
        foreach ((array) @scandir($dir) as $locale) {
            // The same path string OJS uses (Plugin::getLocaleFilename()), so the same cache name.
            if ($locale !== '.' && $locale !== '..' && is_file("$dir/$locale/locale.po")) $files[] = "$dir/$locale/locale.po";
        }
        $signature = '';
        foreach ($files as $file) $signature .= $file . ':' . filesize($file) . ':' . filemtime($file) . ';';
        $signature = md5($signature);
        import('lib.pkp.classes.cache.CacheManager');
        $cacheDir = CacheManager::getFileCachePath();
        $marker = $cacheDir . DIRECTORY_SEPARATOR . 'articleStatisticsDisplay' . DIRECTORY_SEPARATOR . 'locale-files.txt';
        if (@file_get_contents($marker) === $signature) return;
        foreach ($files as $file) @unlink($cacheDir . DIRECTORY_SEPARATOR . 'fc-locale-' . md5($file) . '.php');
        if (!is_dir(dirname($marker))) @mkdir(dirname($marker), 0775, true);
        @file_put_contents($marker, $signature);
    }

    /**
     * @copydoc Plugin::getDisplayName()
     */
    public function getDisplayName() {
        return __('plugins.generic.articleStatisticsDisplay.displayName');
    }

    /**
     * @copydoc Plugin::getDescription()
     */
    public function getDescription() {
        return __('plugins.generic.articleStatisticsDisplay.description');
    }

    /**
     * @copydoc Plugin::getActions()
     */
    public function getActions($request, $actionArgs) {
        $router = $request->getRouter();
        import('lib.pkp.classes.linkAction.request.AjaxModal');
        $actions = parent::getActions($request, $actionArgs);

        if ($this->getEnabled()) {
            $actions = array_merge(
                array(
                    new LinkAction(
                        'settings',
                        new AjaxModal(
                            $router->url($request, null, null, 'manage', null, array(
                                'verb' => 'settings',
                                'plugin' => $this->getName(),
                                'category' => 'generic'
                            )),
                            $this->getDisplayName()
                        ),
                        __('manager.plugins.settings'),
                        null
                    ),
                ),
                $actions
            );
        }

        return $actions;
    }

    /**
     * @copydoc Plugin::manage()
     */
    public function manage($args, $request) {
        switch ($request->getUserVar('verb')) {
            case 'settings':
                $this->import('ArticleStatisticsDisplaySettingsForm');
                $form = new ArticleStatisticsDisplaySettingsForm($this);

                if ($request->getUserVar('save')) {
                    $form->readInputData();
                    if ($form->validate()) {
                        $form->execute();
                        return new JSONMessage(true);
                    }
                }

                $form->initData();
                return new JSONMessage(true, $form->fetch($request));
        }
        return parent::manage($args, $request);
    }

    /**
     * Add custom CSS styles to the page
     */
    public function addCustomStyles($hookName, $args) {
        $templateMgr = $args[0];
        $request = Application::get()->getRequest();

        $templateMgr->addStyleSheet(
            'articleStatisticsDisplay',
            $request->getBaseUrl() . '/' . $this->getPluginPath() . '/styles/articleStatisticsDisplay.css?v=' . $this->_assetStamp('styles/articleStatisticsDisplay.css'),
            array(
                'contexts' => array('frontend'),
                'priority' => STYLE_SEQUENCE_LAST
            )
        );

        return false;
    }

    /**
     * Cache-busting stamp for the plugin's own CSS/JS. OJS only appends its
     * own application version, which does not change when the plugin is
     * updated, so browsers could keep using the previous file.
     */
    private function _assetStamp($relativePath) {
        $mtime = @filemtime(Core::getBaseDir() . '/' . $this->getPluginPath() . '/' . $relativePath);
        return $mtime ? (string) $mtime : '0';
    }

    /**
     * Add JavaScript for positioning and button style
     */
    public function addPositioningScript($hookName, $args) {
        $templateMgr = $args[0];

        $request = Application::get()->getRequest();
        $context = $request->getContext();

        if (!$context) {
            return false;
        }

        $displayStyle = $this->getSetting($context->getId(), 'displayStyle') ?: 'badge';
        // New installations default to "under abstract"; saved settings are kept
        $position = $this->getSetting($context->getId(), 'articleDetailPosition') ?: 'underAbstract';

        // Add main positioning script
        $templateMgr->addJavaScript(
            'articleStatisticsDisplayMain',
            $request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/main.js?v=' . $this->_assetStamp('js/main.js'),
            array(
                'contexts' => array('frontend'),
                'priority' => STYLE_SEQUENCE_LAST
            )
        );

        // Pass settings to JavaScript. The theme name and the core "Abstract"
        // heading let the script find anchors in themes it has no profile for.
        $templateMgr->addHeader(
            'asdSettings',
            '<script>var asdSettings = ' . json_encode(array(
                'position' => $position,
                'style' => $displayStyle,
                'theme' => (string) $context->getData('themePluginPath'),
                'abstractLabel' => __('article.abstract'),
            ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>',
            array(
                'contexts' => array('frontend')
            )
        );

        return false;
    }

    /**
     * Display statistics in article summary (Issue TOC & Homepage)
     */
    public function displayArticleSummaryStats($hookName, $args) {
        $templateMgr =& $args[1];
        $output =& $args[2];

        $request = Application::get()->getRequest();
        $context = $request->getContext();

        if (!$context) {
            return false;
        }

        $showInIssueToc = $this->getSetting($context->getId(), 'showInIssueToc');
        $showInHomepage = $this->getSetting($context->getId(), 'showInHomepage');

        $requestedPage = $request->getRequestedPage();
        $isHomepage = empty($requestedPage) || $requestedPage === 'index';

        if (($isHomepage && !$showInHomepage) || (!$isHomepage && !$showInIssueToc)) {
            return false;
        }

        $article = $templateMgr->getTemplateVars('article');
        if (!$article) {
            return false;
        }

        $showAbstractViews = $this->getSetting($context->getId(), 'showAbstractViews');
        $showGalleyDownloads = $this->getSetting($context->getId(), 'showGalleyDownloads');
        $displayStyle = $this->getSetting($context->getId(), 'displayStyle') ?: 'badge';
        $this->_plain = ($this->getSetting($context->getId(), 'badgeAppearance') === 'plain');

        // One query per statistic for the whole table of contents instead of
        // one query per article and per galley.
        if (!$this->_tocPrefetched) {
            $this->_tocPrefetched = true;
            $this->_prefetchStats($this->_issueArticles($templateMgr), $context->getId(), $showAbstractViews, $showGalleyDownloads);
        }

        $statsHtml = $this->buildStatsHtml($article, $showAbstractViews, $showGalleyDownloads, 'summary', $displayStyle);

        if (!empty($statsHtml)) {
            $output .= $statsHtml;
        }

        return false;
    }

    /**
     * Display statistics in article main view (under title)
     */
    public function displayArticleMainStats($hookName, $args) {
        // Prevent duplicate rendering
        if ($this->_articleStatsRendered) {
            return false;
        }

        $templateMgr =& $args[1];
        $output =& $args[2];

        $request = Application::get()->getRequest();
        $context = $request->getContext();

        if (!$context) {
            return false;
        }

        if (!$this->getSetting($context->getId(), 'showInArticleDetail')) {
            return false;
        }

        $article = $templateMgr->getTemplateVars('article');
        if (!$article) {
            return false;
        }

        $showAbstractViews = $this->getSetting($context->getId(), 'showAbstractViews');
        $showGalleyDownloads = $this->getSetting($context->getId(), 'showGalleyDownloads');
        $displayStyle = $this->getSetting($context->getId(), 'displayStyle') ?: 'badge';
        $this->_plain = ($this->getSetting($context->getId(), 'badgeAppearance') === 'plain');

        $statsHtml = $this->buildStatsHtml($article, $showAbstractViews, $showGalleyDownloads, 'detail', $displayStyle);

        if (!empty($statsHtml)) {
            $output .= $statsHtml;
            $this->_articleStatsRendered = true;
        }

        return false;
    }

    /**
     * Articles listed on the current issue table of contents / homepage
     * (assigned by the core issue handler). Empty elsewhere, e.g. search.
     */
    private function _issueArticles($templateMgr) {
        $articles = array();
        $sections = $templateMgr->getTemplateVars('publishedSubmissions');
        if (is_array($sections)) {
            foreach ($sections as $section) {
                if (!empty($section['articles']) && is_array($section['articles'])) {
                    foreach ($section['articles'] as $submission) {
                        if (is_object($submission)) $articles[] = $submission;
                    }
                }
            }
        }
        return $articles;
    }

    /**
     * Look up abstract views and galley downloads for many articles at once.
     * Uses the same metric type, context and object ids as the core
     * Submission::getViews() / ArticleGalley::getViews(), so the numbers
     * are identical; only the number of queries changes.
     */
    private function _prefetchStats(array $articles, $contextId, $withViews, $withDownloads) {
        $submissionIds = array();
        $fileIds = array();
        foreach ($articles as $article) {
            $id = (int) $article->getId();
            if (!$id || isset($this->_fetchedSubmissions[$id])) continue;
            $submissionIds[] = $id;
            if ($withDownloads) {
                foreach ((array) $article->getGalleys() as $galley) {
                    $fileId = (int) $galley->getFileId();
                    if ($fileId) $fileIds[] = $fileId;
                }
            }
        }
        if (empty($submissionIds)) return;

        try {
            if ($withViews) {
                $this->_abstractViews += $this->_queryMetrics(ASSOC_TYPE_SUBMISSION, $submissionIds, $contextId);
            }
            if ($withDownloads && !empty($fileIds)) {
                $this->_fileDownloads += $this->_queryMetrics(ASSOC_TYPE_SUBMISSION_FILE, $fileIds, $contextId);
            }
            foreach ($submissionIds as $id) {
                $this->_fetchedSubmissions[$id] = true;
            }
        } catch (Throwable $e) {
            // Fall back to the per-article core lookups in buildStatsHtml()
            error_log('articleStatisticsDisplay: batched statistics lookup failed: ' . $e->getMessage());
        }
    }

    /**
     * Sum the primary metric per object id: [id => count]. Ids without any
     * metric are left out (they count as 0).
     */
    private function _queryMetrics($assocType, array $ids, $contextId) {
        import('classes.statistics.StatisticsHelper');
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $filter = array(
            STATISTICS_DIMENSION_ASSOC_TYPE => $assocType,
            STATISTICS_DIMENSION_ASSOC_ID => count($ids) === 1 ? $ids[0] : $ids,
        );
        if ($contextId) {
            $filter[STATISTICS_DIMENSION_CONTEXT_ID] = $contextId;
        }
        $rows = Application::get()->getMetrics(null, array(STATISTICS_DIMENSION_ASSOC_ID), $filter);
        if (!is_array($rows)) {
            throw new Exception('no metrics report available');
        }
        $result = array();
        foreach ($rows as $row) {
            $id = (int) $row[STATISTICS_DIMENSION_ASSOC_ID];
            // With several metric types the core reads the first row; do the same
            if (!isset($result[$id]) && $row[STATISTICS_METRIC] !== null) {
                $result[$id] = (int) $row[STATISTICS_METRIC];
            }
        }
        return $result;
    }

    /**
     * Abstract views of an article
     */
    private function _getAbstractViews($article) {
        $id = (int) $article->getId();
        if (isset($this->_fetchedSubmissions[$id])) {
            return isset($this->_abstractViews[$id]) ? $this->_abstractViews[$id] : 0;
        }
        return method_exists($article, 'getViews') ? (int) $article->getViews() : 0;
    }

    /**
     * Downloads of a galley, read from the galley's own file
     */
    private function _getGalleyDownloads($article, $galley) {
        if (isset($this->_fetchedSubmissions[(int) $article->getId()])) {
            $fileId = (int) $galley->getFileId();
            return ($fileId && isset($this->_fileDownloads[$fileId])) ? $this->_fileDownloads[$fileId] : 0;
        }
        return method_exists($galley, 'getViews') ? (int) $galley->getViews() : 0;
    }

    /**
     * Format a count with the thousands separator of the current locale
     * (2,373 in English, 2.373 in Turkish). Digits stay 0-9.
     */
    protected function formatNumber($number) {
        if ($this->_groupingSeparator === null) {
            $locale = AppLocale::getLocale();
            $separator = null;
            if (class_exists('NumberFormatter')) {
                try {
                    $formatter = new NumberFormatter($locale, NumberFormatter::DECIMAL);
                    $separator = $formatter->getSymbol(NumberFormatter::GROUPING_SEPARATOR_SYMBOL);
                } catch (Throwable $e) { // tara-yoksay: P17 an unknown locale only means: use the fallback table below
                    $separator = null;
                }
            }
            if (!in_array($separator, array(',', '.', ' ', "\xC2\xA0", "\xE2\x80\xAF", "'", "\xE2\x80\x99"), true)) {
                $language = strtolower(substr((string) $locale, 0, 2));
                $dot = array('tr', 'de', 'es', 'it', 'pt', 'id', 'nl', 'da', 'el', 'ro', 'sr', 'hr', 'sl', 'bs', 'vi', 'az');
                $space = array('fr', 'ru', 'uk', 'cs', 'pl', 'sv', 'fi', 'nb', 'sk', 'hu', 'bg', 'kk', 'ka', 'et', 'lt', 'lv');
                if (in_array($language, $dot, true)) {
                    $separator = '.';
                } elseif (in_array($language, $space, true)) {
                    $separator = "\xC2\xA0";
                } else {
                    $separator = ',';
                }
            }
            $this->_groupingSeparator = $separator;
        }
        return number_format((int) $number, 0, '', $this->_groupingSeparator);
    }

    /**
     * Build the HTML for statistics display
     */
    protected function buildStatsHtml($article, $showAbstractViews, $showGalleyDownloads, $displayContext, $displayStyle) {
        // Single-article lookup (article page, search results); no-op when prefetched
        $this->_prefetchStats(array($article), $this->_contextId(), $showAbstractViews, $showGalleyDownloads);

        // Get abstract views
        $abstractViews = 0;
        if ($showAbstractViews) {
            $abstractViews = $this->_getAbstractViews($article);
        }

        // Get galley downloads. Label and count always come from the same
        // galley object, so they stay together when galleys are reordered.
        $galleyStats = array();
        if ($showGalleyDownloads) {
            $galleys = $article->getGalleys();
            if ($galleys) {
                foreach ($galleys as $galley) {
                    $galleyStats[] = array(
                        'label' => $galley->getGalleyLabel(),
                        'views' => $this->_getGalleyDownloads($article, $galley),
                        'fileType' => $galley->getFileType()
                    );
                }
            }
        }

        // Summary (list views) - always use compact style
        if ($displayContext === 'summary') {
            return $this->buildSummaryHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, (int) $article->getId());
        }

        // Detail page - use selected style (badge or inline)
        if ($displayStyle === 'inline') {
            return $this->buildInlineHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext);
        } else {
            return $this->buildBadgeHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext);
        }
    }

    private function _contextId() {
        $context = Application::get()->getRequest()->getContext();
        return $context ? $context->getId() : null;
    }

    private function _e($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Opening tag shared by every container: a labelled group for assistive technology
     */
    private function _openContainer($tag, $class, $articleId = 0) {
        if ($this->_plain) {
            $class .= ' asd-look-plain';
        }
        return '<' . $tag . ' class="' . $class . '" role="group" aria-label="' . $this->_e(__('plugins.generic.articleStatisticsDisplay.statistics')) . '"'
            . ($articleId ? ' data-asd-article="' . (int) $articleId . '"' : '') . '>';
    }

    /**
     * Icon: emoji in the colourful look, a single-colour inline SVG drawn in
     * the text colour (currentColor) in the theme-matching look
     */
    private function _icon($type) {
        if (!$this->_plain) {
            return '<span class="asd-icon" aria-hidden="true">' . ($type === 'views' ? '&#128065;' : '&#128229;') . '</span> ';
        }
        $paths = ($type === 'views')
            ? '<path d="M2 12c2.5-4.6 6-7 10-7s7.5 2.4 10 7c-2.5 4.6-6 7-10 7s-7.5-2.4-10-7z"/><circle cx="12" cy="12" r="3.2"/>'
            : '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M4 17v3h16v-3"/>';
        return '<span class="asd-icon" aria-hidden="true"><svg class="asd-svg" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">'
            . $paths . '</svg></span> ';
    }

    /**
     * Build Summary HTML (Compact buttons for list views)
     */
    protected function buildSummaryHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $articleId = 0) {
        $html = $this->_openContainer('span', 'asd-stats asd-stats-summary', $articleId);

        if ($showAbstractViews) {
            $label = __('plugins.generic.articleStatisticsDisplay.abstractViews');
            $html .= '<span class="asd-stat-compact asd-views" title="' . $this->_e($label) . '">';
            $html .= $this->_icon('views');
            $html .= '<span class="asd-sr">' . $this->_e($label) . ': </span>';
            $html .= '<span class="asd-count">' . $this->formatNumber($abstractViews) . '</span>';
            $html .= '</span>';
        }

        if ($showGalleyDownloads && !empty($galleyStats)) {
            foreach ($galleyStats as $galley) {
                $label = $galley['label'] . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads');
                $html .= '<span class="asd-stat-compact asd-downloads" title="' . $this->_e($label) . '">';
                $html .= $this->_icon('downloads');
                $html .= '<span class="asd-sr">' . $this->_e($label) . ': </span>';
                $html .= '<span class="asd-count">' . $this->formatNumber($galley['views']) . '</span>';
                $html .= '</span>';
            }
        }

        $html .= '</span>';

        return $html;
    }

    /**
     * Build Badge Style HTML (Default - Colorful badges with labels)
     */
    protected function buildBadgeHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext) {
        $containerClass = ($displayContext === 'detail') ? 'asd-stats asd-stats-detail asd-style-badge' : 'asd-stats asd-stats-summary asd-style-badge';

        // Use span for summary (inline), div for detail (block)
        $tag = ($displayContext === 'detail') ? 'div' : 'span';

        $html = $this->_openContainer($tag, $containerClass);

        if ($showAbstractViews) {
            $label = __('plugins.generic.articleStatisticsDisplay.abstractViews');
            $html .= '<span class="asd-stat asd-abstract-views" title="' . $this->_e($label) . '">';
            $html .= $this->_icon('views');
            $html .= '<span class="asd-label">' . $this->_e($label) . ':</span> ';
            $html .= '<span class="asd-count">' . $this->formatNumber($abstractViews) . '</span>';
            $html .= '</span>';
        }

        if ($showGalleyDownloads && !empty($galleyStats)) {
            foreach ($galleyStats as $galley) {
                $label = $galley['label'] . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads');
                $html .= '<span class="asd-stat asd-galley-downloads" title="' . $this->_e($label) . '">';
                $html .= $this->_icon('downloads');
                $html .= '<span class="asd-label">' . $this->_e($label) . ':</span> ';
                $html .= '<span class="asd-count">' . $this->formatNumber($galley['views']) . '</span>';
                $html .= '</span>';
            }
        }

        $html .= '</' . $tag . '>';

        return $html;
    }

    /**
     * Build Inline Style HTML (Clean text with labels)
     */
    protected function buildInlineHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext) {
        $containerClass = ($displayContext === 'detail') ? 'asd-stats asd-stats-detail asd-style-inline' : 'asd-stats asd-stats-summary asd-style-inline';

        // Use span for summary (inline), div for detail (block)
        $tag = ($displayContext === 'detail') ? 'div' : 'span';

        $html = $this->_openContainer($tag, $containerClass);

        if ($showAbstractViews) {
            $html .= '<span class="asd-stat-inline">';
            $html .= $this->_icon('views');
            $html .= '<span class="asd-label">' . $this->_e(__('plugins.generic.articleStatisticsDisplay.abstractViews')) . ':</span> ';
            $html .= '<span class="asd-count">' . $this->formatNumber($abstractViews) . '</span>';
            $html .= '</span>';
        }

        if ($showGalleyDownloads && !empty($galleyStats)) {
            foreach ($galleyStats as $galley) {
                $html .= '<span class="asd-stat-inline">';
                $html .= $this->_icon('downloads');
                $html .= '<span class="asd-label">' . $this->_e($galley['label'] . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads')) . ':</span> ';
                $html .= '<span class="asd-count">' . $this->formatNumber($galley['views']) . '</span>';
                $html .= '</span>';
            }
        }

        $html .= '</' . $tag . '>';

        return $html;
    }

    /**
     * @copydoc Plugin::getInstallSitePluginSettingsFile()
     */
    public function getInstallSitePluginSettingsFile() {
        return $this->getPluginPath() . '/settings.xml';
    }
}
