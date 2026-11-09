<?php
/**
 * @file plugins/generic/articleStatisticsDisplay/ArticleStatisticsDisplaySettingsForm.php
 *
 * Copyright (c) 2026 Kerim Sarıgül
 * Distributed under the GNU GPL v3.
 *
 * @class ArticleStatisticsDisplaySettingsForm
 * @brief Form for journal managers to modify Article Statistics Display plugin settings
 */

namespace APP\plugins\generic\articleStatisticsDisplay;

use APP\core\Application;
use APP\template\TemplateManager;
use PKP\form\Form;
use PKP\form\validation\FormValidatorCSRF;
use PKP\form\validation\FormValidatorPost;

class ArticleStatisticsDisplaySettingsForm extends Form
{
    /** @var ArticleStatisticsDisplayPlugin */
    private $plugin;

    /** @var int */
    private $contextId;

    /**
     * Constructor
     *
     * @param ArticleStatisticsDisplayPlugin $plugin
     */
    public function __construct($plugin)
    {
        parent::__construct($plugin->getTemplateResource('settingsForm.tpl'));
        $this->plugin = $plugin;
        $this->contextId = Application::get()->getRequest()->getContext()->getId();

        $this->addCheck(new FormValidatorPost($this));
        $this->addCheck(new FormValidatorCSRF($this));
    }

    /**
     * Initialize form data
     */
    public function initData()
    {
        $plugin = $this->plugin;
        $contextId = $this->contextId;

        $this->setData('showInArticleDetail', $plugin->getSetting($contextId, 'showInArticleDetail'));
        $this->setData('showInIssueToc', $plugin->getSetting($contextId, 'showInIssueToc'));
        $this->setData('showInHomepage', $plugin->getSetting($contextId, 'showInHomepage'));
        $this->setData('showAbstractViews', $plugin->getSetting($contextId, 'showAbstractViews'));
        $this->setData('showGalleyDownloads', $plugin->getSetting($contextId, 'showGalleyDownloads'));
        $this->setData('displayStyle', $plugin->getSetting($contextId, 'displayStyle') ?: 'badge');
        $this->setData('badgeAppearance', $plugin->getSetting($contextId, 'badgeAppearance') === 'plain' ? 'plain' : 'colorful');
        $this->setData('articleDetailPosition', $plugin->getSetting($contextId, 'articleDetailPosition') ?: 'underAbstract');
    }

    /**
     * Assign form data to user-submitted data
     */
    public function readInputData()
    {
        $this->readUserVars([
            'showInArticleDetail',
            'showInIssueToc',
            'showInHomepage',
            'showAbstractViews',
            'showGalleyDownloads',
            'displayStyle',
            'badgeAppearance',
            'articleDetailPosition'
        ]);
    }

    /**
     * @copydoc Form::fetch()
     */
    public function fetch($request, $template = null, $display = false)
    {
        $templateMgr = TemplateManager::getManager($request);
        $templateMgr->assign('pluginName', $this->plugin->getName());

        $templateMgr->assign('displayStyles', [
            'badge' => __('plugins.generic.articleStatisticsDisplay.style.badge'),
            'inline' => __('plugins.generic.articleStatisticsDisplay.style.inline')
        ]);

        $templateMgr->assign('badgeAppearances', [
            'colorful' => __('plugins.generic.articleStatisticsDisplay.appearance.colorful'),
            'plain' => __('plugins.generic.articleStatisticsDisplay.appearance.plain')
        ]);

        $templateMgr->assign('articlePositions', [
            'underTitle' => __('plugins.generic.articleStatisticsDisplay.position.underTitle'),
            'underAbstract' => __('plugins.generic.articleStatisticsDisplay.position.underAbstract'),
            'sidebar' => __('plugins.generic.articleStatisticsDisplay.position.sidebar')
        ]);

        return parent::fetch($request, $template, $display);
    }

    /**
     * @copydoc Form::execute()
     */
    public function execute(...$functionArgs)
    {
        $plugin = $this->plugin;
        $contextId = $this->contextId;

        $plugin->updateSetting($contextId, 'showInArticleDetail', $this->getData('showInArticleDetail') ? true : false);
        $plugin->updateSetting($contextId, 'showInIssueToc', $this->getData('showInIssueToc') ? true : false);
        $plugin->updateSetting($contextId, 'showInHomepage', $this->getData('showInHomepage') ? true : false);
        $plugin->updateSetting($contextId, 'showAbstractViews', $this->getData('showAbstractViews') ? true : false);
        $plugin->updateSetting($contextId, 'showGalleyDownloads', $this->getData('showGalleyDownloads') ? true : false);
        $plugin->updateSetting($contextId, 'badgeAppearance', $this->getData('badgeAppearance') === 'plain' ? 'plain' : 'colorful');
        $plugin->updateSetting($contextId, 'displayStyle', in_array($this->getData('displayStyle'), ['badge', 'inline'], true) ? $this->getData('displayStyle') : 'badge');
        $plugin->updateSetting($contextId, 'articleDetailPosition', in_array($this->getData('articleDetailPosition'), ['underTitle', 'underAbstract', 'sidebar'], true) ? $this->getData('articleDetailPosition') : 'underTitle');

        parent::execute(...$functionArgs);
    }
}
