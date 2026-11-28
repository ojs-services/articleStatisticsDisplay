<?php
/**
 * @file plugins/generic/articleStatisticsDisplay/ArticleStatisticsDisplayPlugin.php
 *
 * Copyright (c) 2026 Kerim Sarıgül
 * Distributed under the GNU GPL v3.
 *
 * @class ArticleStatisticsDisplayPlugin
 * @brief Plugin to display article view and galley download statistics (OJS 3.4 and 3.5)
 */

namespace APP\plugins\generic\articleStatisticsDisplay;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\core\Core;
use PKP\core\JSONMessage;
use PKP\facades\Locale;
use PKP\linkAction\LinkAction;
use PKP\linkAction\request\AjaxModal;
use PKP\plugins\GenericPlugin;
use PKP\plugins\Hook;
use PKP\statistics\PKPStatisticsHelper;

class ArticleStatisticsDisplayPlugin extends GenericPlugin
{
    /** @var bool Flag to prevent duplicate rendering on article page */
    private $articleStatsRendered = false;

    /** @var array submission id => abstract views (prefetched) */
    private $abstractViews = [];

    /** @var array submission file id => downloads (prefetched) */
    private $fileDownloads = [];

    /** @var array submission ids already looked up */
    private $fetchedSubmissions = [];

    /** @var bool Whether the issue table of contents was prefetched */
    private $tocPrefetched = false;

    /** @var string|null Thousands separator for the current locale */
    private $groupingSeparator = null;

    /** @var bool Theme-matching ("plain") badge look instead of the colourful one */
    private $plain = false;

    /** This plugin's locale keys start with this */
    public const LOCALE_PREFIX = 'plugins.generic.articleStatisticsDisplay.';

    /** @var bool The English fallback was registered in this request already */
    private static $englishFallbackRegistered = false;

    /**
     * @copydoc Plugin::register()
     */
    public function register($category, $path, $mainContextId = null)
    {
        if (!parent::register($category, $path, $mainContextId)) {
            return false;
        }

        // Before the "enabled" check: the plugin list shows the name and the
        // description of a plugin that is switched off as well.
        $this->registerEnglishFallback();

        if ($this->getEnabled($mainContextId)) {
            Hook::add('TemplateManager::display', [$this, 'addCustomStyles']);
            Hook::add('Templates::Issue::Issue::Article', [$this, 'displayArticleSummaryStats']);
            Hook::add('Templates::Article::Main', [$this, 'displayArticleMainStats']);
            Hook::add('TemplateManager::display', [$this, 'addPositioningScript']);
        }

        return true;
    }

    /**
     * English fallback for this plugin's own texts (OJS 3.4/3.5 show ##key##
     * for a missing key). OJS calls this hook only for a key it did not
     * find; only keys with this plugin's prefix are answered. Not
     * Locale::registerLoader(), which is broken in OJS 3.4.0.10 and 3.5.
     */
    private function registerEnglishFallback(): void
    {
        if (self::$englishFallbackRegistered) {
            return; // the plugin may be set up more than once in a request
        }
        self::$englishFallbackRegistered = true;
        Hook::add('Locale::translate', function (string $hookName, array $args): bool {
            $value = &$args[0];
            $key = (string) $args[1];
            $locale = (string) $args[4];
            if ($locale === 'en' || strpos($key, self::LOCALE_PREFIX) !== 0) {
                return Hook::CONTINUE;
            }
            $english = $args[3] === null
                ? Locale::get($key, (array) $args[2], 'en')
                : Locale::choice($key, (int) $args[3], (array) $args[2], 'en');
            if (strpos($english, '##') === 0) {
                return Hook::CONTINUE; // not in English either: stays ##key##
            }
            $value = $english;
            return Hook::ABORT;
        });
    }

    /**
     * @copydoc Plugin::getDisplayName()
     */
    public function getDisplayName()
    {
        return __('plugins.generic.articleStatisticsDisplay.displayName');
    }

    /**
     * @copydoc Plugin::getDescription()
     */
    public function getDescription()
    {
        return __('plugins.generic.articleStatisticsDisplay.description');
    }

    /**
     * @copydoc Plugin::getActions()
     */
    public function getActions($request, $actionArgs)
    {
        $router = $request->getRouter();
        $actions = parent::getActions($request, $actionArgs);

        if ($this->getEnabled()) {
            $actions = array_merge(
                [
                    new LinkAction(
                        'settings',
                        new AjaxModal(
                            $router->url($request, null, null, 'manage', null, [
                                'verb' => 'settings',
                                'plugin' => $this->getName(),
                                'category' => 'generic'
                            ]),
                            $this->getDisplayName()
                        ),
                        __('manager.plugins.settings'),
                        null
                    ),
                ],
                $actions
            );
        }

        return $actions;
    }

    /**
     * @copydoc Plugin::manage()
     */
    public function manage($args, $request)
    {
        switch ($request->getUserVar('verb')) {
            case 'settings':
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
    public function addCustomStyles($hookName, $args)
    {
        $templateMgr = $args[0];
        $request = Application::get()->getRequest();

        $templateMgr->addStyleSheet(
            'articleStatisticsDisplay',
            $request->getBaseUrl() . '/' . $this->getPluginPath() . '/styles/articleStatisticsDisplay.css?v=' . $this->assetStamp('styles/articleStatisticsDisplay.css'),
            [
                'contexts' => ['frontend'],
                'priority' => TemplateManager::STYLE_SEQUENCE_LAST
            ]
        );

        return false;
    }

    /**
     * Cache-busting stamp for the plugin's own CSS/JS. OJS only appends its
     * own application version, which does not change when the plugin is
     * updated, so browsers could keep using the previous file.
     */
    private function assetStamp($relativePath)
    {
        $mtime = @filemtime(Core::getBaseDir() . '/' . $this->getPluginPath() . '/' . $relativePath);
        return $mtime ? (string) $mtime : '0';
    }

    /**
     * Add JavaScript for positioning and button style
     */
    public function addPositioningScript($hookName, $args)
    {
        $templateMgr = $args[0];

        $request = Application::get()->getRequest();
        $context = $request->getContext();

        if (!$context) {
            return false;
        }

        $displayStyle = $this->getSetting($context->getId(), 'displayStyle') ?: 'badge';
        // New installations default to "under abstract"; saved settings are kept
        $position = $this->getSetting($context->getId(), 'articleDetailPosition') ?: 'underAbstract';

        $templateMgr->addJavaScript(
            'articleStatisticsDisplayMain',
            $request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/main.js?v=' . $this->assetStamp('js/main.js'),
            [
                'contexts' => ['frontend'],
                'priority' => TemplateManager::STYLE_SEQUENCE_LAST
            ]
        );

        // Pass settings to JavaScript. The theme name and the core "Abstract"
        // heading let the script find anchors in themes it has no profile for.
        $templateMgr->addHeader(
            'asdSettings',
            '<script>var asdSettings = ' . json_encode([
                'position' => $position,
                'style' => $displayStyle,
                'theme' => (string) $context->getData('themePluginPath'),
                'abstractLabel' => __('article.abstract'),
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>',
            [
                'contexts' => ['frontend']
            ]
        );

        return false;
    }

    /**
     * Display statistics in article summary (Issue TOC & Homepage)
     */
    public function displayArticleSummaryStats($hookName, $args)
    {
        $templateMgr = &$args[1];
        $output = &$args[2];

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
        $this->plain = ($this->getSetting($context->getId(), 'badgeAppearance') === 'plain');

        // One query per statistic for the whole table of contents instead of
        // one query per article and per galley.
        if (!$this->tocPrefetched) {
            $this->tocPrefetched = true;
            $this->prefetchStats($this->issueArticles($templateMgr), $context->getId(), $showAbstractViews, $showGalleyDownloads);
        }

        $statsHtml = $this->buildStatsHtml($article, $showAbstractViews, $showGalleyDownloads, 'summary', $displayStyle);

        if (!empty($statsHtml)) {
            $output .= $statsHtml;
        }

        return false;
    }

    /**
     * Display statistics in article main view
     */
    public function displayArticleMainStats($hookName, $args)
    {
        if ($this->articleStatsRendered) {
            return false;
        }

        $templateMgr = &$args[1];
        $output = &$args[2];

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
        $this->plain = ($this->getSetting($context->getId(), 'badgeAppearance') === 'plain');

        $statsHtml = $this->buildStatsHtml($article, $showAbstractViews, $showGalleyDownloads, 'detail', $displayStyle);

        if (!empty($statsHtml)) {
            $output .= $statsHtml;
            $this->articleStatsRendered = true;
        }

        return false;
    }

    /**
     * Articles listed on the current issue table of contents / homepage
     * (assigned by the core issue handler). Empty elsewhere, e.g. search.
     */
    private function issueArticles($templateMgr)
    {
        $articles = [];
        $sections = $templateMgr->getTemplateVars('publishedSubmissions');
        if (is_array($sections)) {
            foreach ($sections as $section) {
                if (!empty($section['articles']) && is_iterable($section['articles'])) {
                    foreach ($section['articles'] as $submission) {
                        if (is_object($submission)) {
                            $articles[] = $submission;
                        }
                    }
                }
            }
        }
        return $articles;
    }

    /**
     * The usage statistics service (3.5: Laravel container, 3.4: Services)
     */
    private function statsService()
    {
        if (function_exists('app') && app()->bound('publicationStats')) {
            return app()->get('publicationStats');
        }
        return \APP\core\Services::get('publicationStats');
    }

    /**
     * Galleys of the article's current publication
     */
    private function galleysOf($article)
    {
        $galleys = $article->getGalleys();
        if ($galleys instanceof \Traversable) {
            $galleys = iterator_to_array($galleys, false);
        }
        return is_array($galleys) ? $galleys : [];
    }

    /**
     * Look up abstract views and galley downloads for many articles at once.
     * Uses the same filters as the OJS 3.4 core Submission::getViews() and
     * Galley::getViews() (whole period up to yesterday, current journal),
     * so the numbers are the same; only the number of queries changes.
     */
    private function prefetchStats(array $articles, $contextId, $withViews, $withDownloads)
    {
        $submissionIds = [];
        $fileIds = [];
        foreach ($articles as $article) {
            $id = (int) $article->getId();
            if (!$id || isset($this->fetchedSubmissions[$id])) {
                continue;
            }
            $submissionIds[] = $id;
            if ($withDownloads) {
                foreach ($this->galleysOf($article) as $galley) {
                    $fileId = (int) $galley->getData('submissionFileId');
                    if ($fileId) {
                        $fileIds[] = $fileId;
                    }
                }
            }
        }
        if (empty($submissionIds) || !$contextId) {
            return;
        }

        try {
            if ($withViews) {
                $this->abstractViews += $this->sumMetrics(
                    ['submissionIds' => $submissionIds, 'assocTypes' => [Application::ASSOC_TYPE_SUBMISSION]],
                    PKPStatisticsHelper::STATISTICS_DIMENSION_SUBMISSION_ID,
                    $contextId
                );
            }
            if ($withDownloads && !empty($fileIds)) {
                $this->fileDownloads += $this->sumMetrics(
                    ['submissionFileIds' => array_values(array_unique($fileIds))],
                    PKPStatisticsHelper::STATISTICS_DIMENSION_SUBMISSION_FILE_ID,
                    $contextId
                );
            }
        } catch (\Throwable $e) {
            error_log('articleStatisticsDisplay: statistics lookup failed: ' . $e->getMessage());
        }
        // Looked up (or failed): either way count missing values as 0
        foreach ($submissionIds as $id) {
            $this->fetchedSubmissions[$id] = true;
        }
    }

    /**
     * Sum of the metric per id: [id => count]. Ids without metrics are left out.
     */
    private function sumMetrics(array $filters, $column, $contextId)
    {
        $args = array_merge([
            'dateStart' => PKPStatisticsHelper::STATISTICS_EARLIEST_DATE,
            'dateEnd' => date('Y-m-d', strtotime('yesterday')),
            'contextIds' => [(int) $contextId],
        ], $filters);
        $rows = $this->statsService()->getQueryBuilder($args)->getSum([$column])->get();
        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row->{$column}] = (int) $row->metric;
        }
        return $result;
    }

    /**
     * Format a count with the thousands separator of the current locale
     * (2,373 in English, 2.373 in Turkish). Digits stay 0-9.
     */
    protected function formatNumber($number)
    {
        if ($this->groupingSeparator === null) {
            $locale = (string) Locale::getLocale();
            $separator = null;
            if (class_exists(\NumberFormatter::class)) {
                try {
                    $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
                    $separator = $formatter->getSymbol(\NumberFormatter::GROUPING_SEPARATOR_SYMBOL);
                } catch (\Throwable $e) { // tara-yoksay: P17 an unknown locale only means: use the fallback table below
                    $separator = null;
                }
            }
            if (!in_array($separator, [',', '.', ' ', "\xC2\xA0", "\xE2\x80\xAF", "'", "\xE2\x80\x99"], true)) {
                $language = strtolower(substr($locale, 0, 2));
                $dot = ['tr', 'de', 'es', 'it', 'pt', 'id', 'nl', 'da', 'el', 'ro', 'sr', 'hr', 'sl', 'bs', 'vi', 'az'];
                $space = ['fr', 'ru', 'uk', 'cs', 'pl', 'sv', 'fi', 'nb', 'sk', 'hu', 'bg', 'kk', 'ka', 'et', 'lt', 'lv'];
                if (in_array($language, $dot, true)) {
                    $separator = '.';
                } elseif (in_array($language, $space, true)) {
                    $separator = "\xC2\xA0";
                } else {
                    $separator = ',';
                }
            }
            $this->groupingSeparator = $separator;
        }
        return number_format((int) $number, 0, '', $this->groupingSeparator);
    }

    /**
     * Build the HTML for statistics display
     */
    protected function buildStatsHtml($article, $showAbstractViews, $showGalleyDownloads, $displayContext, $displayStyle)
    {
        $context = Application::get()->getRequest()->getContext();
        // Single-article lookup (article page, search results); no-op when prefetched
        $this->prefetchStats([$article], $context ? $context->getId() : null, $showAbstractViews, $showGalleyDownloads);
        $id = (int) $article->getId();

        $abstractViews = 0;
        if ($showAbstractViews) {
            $abstractViews = $this->abstractViews[$id] ?? 0;
        }

        // Label and count always come from the same galley (its own file),
        // so they stay together when galleys are reordered.
        $galleyStats = [];
        if ($showGalleyDownloads) {
            foreach ($this->galleysOf($article) as $galley) {
                $fileId = (int) $galley->getData('submissionFileId');
                $galleyStats[] = [
                    'label' => $galley->getGalleyLabel(),
                    'views' => ($fileId && isset($this->fileDownloads[$fileId])) ? $this->fileDownloads[$fileId] : 0,
                    'fileType' => $galley->getFileType()
                ];
            }
        }

        if ($displayContext === 'summary') {
            return $this->buildSummaryHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $id);
        }

        if ($displayStyle === 'inline') {
            return $this->buildInlineHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext);
        }
        return $this->buildBadgeHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext);
    }

    private function e($text)
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Opening tag shared by every container: a labelled group for assistive technology
     */
    private function openContainer($tag, $class, $articleId = 0)
    {
        if ($this->plain) {
            $class .= ' asd-look-plain';
        }
        return '<' . $tag . ' class="' . $class . '" role="group" aria-label="' . $this->e(__('plugins.generic.articleStatisticsDisplay.statistics')) . '"'
            . ($articleId ? ' data-asd-article="' . (int) $articleId . '"' : '') . '>';
    }

    /**
     * Icon: emoji in the colourful look, a single-colour inline SVG drawn in
     * the text colour (currentColor) in the theme-matching look
     */
    private function icon($type)
    {
        if (!$this->plain) {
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
    protected function buildSummaryHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $articleId = 0)
    {
        $html = $this->openContainer('span', 'asd-stats asd-stats-summary', $articleId);

        if ($showAbstractViews) {
            $label = __('plugins.generic.articleStatisticsDisplay.abstractViews');
            $html .= '<span class="asd-stat-compact asd-views" title="' . $this->e($label) . '">';
            $html .= $this->icon('views');
            $html .= '<span class="asd-sr">' . $this->e($label) . ': </span>';
            $html .= '<span class="asd-count">' . $this->formatNumber($abstractViews) . '</span>';
            $html .= '</span>';
        }

        if ($showGalleyDownloads && !empty($galleyStats)) {
            foreach ($galleyStats as $galley) {
                $label = $galley['label'] . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads');
                $html .= '<span class="asd-stat-compact asd-downloads" title="' . $this->e($label) . '">';
                $html .= $this->icon('downloads');
                $html .= '<span class="asd-sr">' . $this->e($label) . ': </span>';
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
    protected function buildBadgeHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext)
    {
        $containerClass = ($displayContext === 'detail') ? 'asd-stats asd-stats-detail asd-style-badge' : 'asd-stats asd-stats-summary asd-style-badge';
        $tag = ($displayContext === 'detail') ? 'div' : 'span';

        $html = $this->openContainer($tag, $containerClass);

        if ($showAbstractViews) {
            $label = __('plugins.generic.articleStatisticsDisplay.abstractViews');
            $html .= '<span class="asd-stat asd-abstract-views" title="' . $this->e($label) . '">';
            $html .= $this->icon('views');
            $html .= '<span class="asd-label">' . $this->e($label) . ':</span> ';
            $html .= '<span class="asd-count">' . $this->formatNumber($abstractViews) . '</span>';
            $html .= '</span>';
        }

        if ($showGalleyDownloads && !empty($galleyStats)) {
            foreach ($galleyStats as $galley) {
                $label = $galley['label'] . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads');
                $html .= '<span class="asd-stat asd-galley-downloads" title="' . $this->e($label) . '">';
                $html .= $this->icon('downloads');
                $html .= '<span class="asd-label">' . $this->e($label) . ':</span> ';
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
    protected function buildInlineHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext)
    {
        $containerClass = ($displayContext === 'detail') ? 'asd-stats asd-stats-detail asd-style-inline' : 'asd-stats asd-stats-summary asd-style-inline';
        $tag = ($displayContext === 'detail') ? 'div' : 'span';

        $html = $this->openContainer($tag, $containerClass);

        if ($showAbstractViews) {
            $html .= '<span class="asd-stat-inline">';
            $html .= $this->icon('views');
            $html .= '<span class="asd-label">' . $this->e(__('plugins.generic.articleStatisticsDisplay.abstractViews')) . ':</span> ';
            $html .= '<span class="asd-count">' . $this->formatNumber($abstractViews) . '</span>';
            $html .= '</span>';
        }

        if ($showGalleyDownloads && !empty($galleyStats)) {
            foreach ($galleyStats as $galley) {
                $html .= '<span class="asd-stat-inline">';
                $html .= $this->icon('downloads');
                $html .= '<span class="asd-label">' . $this->e($galley['label'] . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads')) . ':</span> ';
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
    public function getInstallSitePluginSettingsFile()
    {
        return $this->getPluginPath() . '/settings.xml';
    }
}
