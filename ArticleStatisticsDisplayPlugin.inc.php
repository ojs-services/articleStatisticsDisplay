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

    /** @var bool Theme-matching ("plain") badge look instead of the colourful one */
    private $_plain = false;

    /**
     * @copydoc Plugin::register()
     */
    public function register($category, $path, $mainContextId = null) {
        if (!parent::register($category, $path, $mainContextId)) {
            return false;
        }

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
        $position = $this->getSetting($context->getId(), 'articleDetailPosition') ?: 'underTitle';
        
        // Add main positioning script
        $templateMgr->addJavaScript(
            'articleStatisticsDisplayMain',
            $request->getBaseUrl() . '/' . $this->getPluginPath() . '/js/main.js?v=' . $this->_assetStamp('js/main.js'),
            array(
                'contexts' => array('frontend'),
                'priority' => STYLE_SEQUENCE_LAST
            )
        );
        
        // Pass settings to JavaScript
        $templateMgr->addHeader(
            'asdSettings',
            '<script>var asdSettings = ' . json_encode(array(
                'position' => $position,
                'style' => $displayStyle
            )) . ';</script>',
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
        
        // For button style on article page, we handle it differently (via JS)
        // But we still show abstract views with a button
        $statsHtml = $this->buildStatsHtml($article, $showAbstractViews, $showGalleyDownloads, 'detail', $displayStyle);
        
        if (!empty($statsHtml)) {
            $output .= $statsHtml;
            $this->_articleStatsRendered = true;
        }
        
        return false;
    }

    /**
     * Build the HTML for statistics display
     */
    protected function buildStatsHtml($article, $showAbstractViews, $showGalleyDownloads, $displayContext, $displayStyle) {
        // Get abstract views
        $abstractViews = 0;
        if ($showAbstractViews && method_exists($article, 'getViews')) {
            $abstractViews = (int)$article->getViews();
        }
        
        // Get galley downloads
        $galleyStats = array();
        if ($showGalleyDownloads) {
            $galleys = $article->getGalleys();
            if ($galleys) {
                foreach ($galleys as $galley) {
                    $views = 0;
                    if (method_exists($galley, 'getViews')) {
                        $views = (int)$galley->getViews();
                    }
                    $galleyStats[] = array(
                        'label' => $galley->getGalleyLabel(),
                        'views' => $views,
                        'fileType' => $galley->getFileType()
                    );
                }
            }
        }
        
        // Summary (list views) - always use compact style
        if ($displayContext === 'summary') {
            return $this->buildSummaryHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads);
        }
        
        // Detail page - use selected style (badge or inline)
        if ($displayStyle === 'inline') {
            return $this->buildInlineHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext);
        } else {
            return $this->buildBadgeHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads, $displayContext);
        }
    }

    /**
     * Build Summary HTML (Compact buttons for list views)
     */
    protected function buildSummaryHtml($abstractViews, $galleyStats, $showAbstractViews, $showGalleyDownloads) {
        $html = $this->_open('span', 'asd-stats asd-stats-summary');
        
        if ($showAbstractViews) {
            $html .= '<span class="asd-stat-compact asd-views" title="' . __('plugins.generic.articleStatisticsDisplay.abstractViews') . '">';
            $html .= $this->_icon('views');
            $html .= $this->_sr(__('plugins.generic.articleStatisticsDisplay.abstractViews'));
            $html .= '<span class="asd-count">' . number_format($abstractViews) . '</span>';
            $html .= '</span>';
        }
        
        if ($showGalleyDownloads && !empty($galleyStats)) {
            foreach ($galleyStats as $galley) {
                $html .= '<span class="asd-stat-compact asd-downloads" title="' . htmlspecialchars($galley['label']) . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads') . '">';
                $html .= $this->_icon('downloads');
                $html .= $this->_sr($galley['label'] . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads'));
                $html .= '<span class="asd-count">' . number_format($galley['views']) . '</span>';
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
        
        $html = $this->_open($tag, $containerClass);
        
        if ($showAbstractViews) {
            $html .= '<span class="asd-stat asd-abstract-views" title="' . __('plugins.generic.articleStatisticsDisplay.abstractViews') . '">';
            $html .= $this->_icon('views');
            $html .= '<span class="asd-label">' . __('plugins.generic.articleStatisticsDisplay.abstractViews') . ':</span> ';
            $html .= '<span class="asd-count">' . number_format($abstractViews) . '</span>';
            $html .= '</span>';
        }
        
        if ($showGalleyDownloads && !empty($galleyStats)) {
            foreach ($galleyStats as $galley) {
                $html .= '<span class="asd-stat asd-galley-downloads" title="' . htmlspecialchars($galley['label']) . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads') . '">';
                $html .= $this->_icon('downloads');
                $html .= '<span class="asd-label">' . htmlspecialchars($galley['label']) . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads') . ':</span> ';
                $html .= '<span class="asd-count">' . number_format($galley['views']) . '</span>';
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
        
        $html = $this->_open($tag, $containerClass);
        
        if ($showAbstractViews) {
            $html .= '<span class="asd-stat-inline">';
            $html .= $this->_icon('views');
            $html .= '<span class="asd-label">' . __('plugins.generic.articleStatisticsDisplay.abstractViews') . ':</span> ';
            $html .= '<span class="asd-count">' . number_format($abstractViews) . '</span>';
            $html .= '</span>';
        }
        
        if ($showGalleyDownloads && !empty($galleyStats)) {
            foreach ($galleyStats as $galley) {
                $html .= '<span class="asd-stat-inline">';
                $html .= $this->_icon('downloads');
                $html .= '<span class="asd-label">' . htmlspecialchars($galley['label']) . ' ' . __('plugins.generic.articleStatisticsDisplay.downloads') . ':</span> ';
                $html .= '<span class="asd-count">' . number_format($galley['views']) . '</span>';
                $html .= '</span>';
            }
        }
        
        $html .= '</' . $tag . '>';
        
        return $html;
    }

    /**
     * Opening tag of a statistics box. The colourful look keeps the 1.2.5
     * markup unchanged; the plain look adds its class and a labelled group.
     */
    private function _open($tag, $class) {
        if (!$this->_plain) {
            return '<' . $tag . ' class="' . $class . '">';
        }
        return '<' . $tag . ' class="' . $class . ' asd-look-plain" role="group" aria-label="'
            . htmlspecialchars(__('plugins.generic.articleStatisticsDisplay.statistics'), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Icon: emoji in the colourful look (as before), a single-colour inline
     * SVG drawn in the text colour in the plain look
     */
    private function _icon($type) {
        if (!$this->_plain) {
            return '<span class="asd-icon">' . ($type === 'views' ? '&#128065;' : '&#128229;') . '</span> ';
        }
        $paths = ($type === 'views')
            ? '<path d="M2 12c2.5-4.6 6-7 10-7s7.5 2.4 10 7c-2.5 4.6-6 7-10 7s-7.5-2.4-10-7z"/><circle cx="12" cy="12" r="3.2"/>'
            : '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M4 17v3h16v-3"/>';
        return '<span class="asd-icon" aria-hidden="true"><svg class="asd-svg" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">'
            . $paths . '</svg></span> ';
    }

    /**
     * Label for screen readers in the compact list view (plain look only)
     */
    private function _sr($text) {
        if (!$this->_plain) {
            return '';
        }
        return '<span class="asd-sr">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . ': </span>';
    }

    /**
     * @copydoc Plugin::getInstallSitePluginSettingsFile()
     */
    public function getInstallSitePluginSettingsFile() {
        return $this->getPluginPath() . '/settings.xml';
    }
}
