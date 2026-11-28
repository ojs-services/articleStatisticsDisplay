<?php
/**
 * @file plugins/generic/articleStatisticsDisplay/ArticleStatisticsDisplayWrongLine.php
 *
 * Copyright (c) 2026 Kerim Sarıgül
 * Distributed under the GNU GPL v3.
 *
 * @class ArticleStatisticsDisplayPlugin
 * @brief Placeholder that index.php loads instead of the plugin when this
 *  OJS 3.3 package sits in OJS 3.4 or later (wrong package uploaded, or OJS
 *  upgraded). It adds no hooks and cannot be enabled; the plugin list says
 *  what to do, and the plugin can be deleted there. Its texts are inline:
 *  the locale folders of this package use the OJS 3.3 names.
 */

class ArticleStatisticsDisplayPlugin extends \PKP\plugins\GenericPlugin {

    /** @var array language => [name, description] */
    const TEXTS = array(
        'en' => array(
            'Article Statistics Display: wrong package',
            'This copy of Article Statistics Display is the package for OJS 3.3 and does not run on this OJS version. Delete it here, then upload the articleStatisticsDisplay package for OJS 3.4-3.5 (file name starting with articleStatisticsDisplay-ojs3.4-3.5) with "Upload A New Plugin". The settings stay.',
        ),
        'tr' => array(
            'Makale İstatistik Gösterimi: yanlış paket',
            'Bu Makale İstatistik Gösterimi kopyası OJS 3.3 paketidir ve bu OJS sürümünde çalışmaz. Burada silin, ardından OJS 3.4-3.5 paketini (dosya adı articleStatisticsDisplay-ojs3.4-3.5 ile başlar) "Yeni Bir Eklenti Yükle" ile yükleyin. Ayarlar korunur.',
        ),
    );

    /**
     * @copydoc Plugin::register()
     */
    public function register($category, $path, $mainContextId = null) {
        return parent::register($category, $path, $mainContextId);
    }

    public function getDisplayName() {
        return $this->_text(0);
    }

    public function getDescription() {
        return $this->_text(1);
    }

    public function getCanEnable() {
        return false;
    }

    // Shown as off in the plugin list (nothing runs); the saved "enabled"
    // setting is left as it is for the right package.
    public function getEnabled($contextId = null) {
        return false;
    }

    public function isSitePlugin() {
        return false;
    }

    private function _text($i) {
        // This file runs only on OJS 3.4+ (see index.php)
        try {
            $locale = (string) \PKP\facades\Locale::getLocale();
        } catch (\Throwable $e) {
            $locale = 'en';
        }
        $language = substr($locale, 0, 2);
        $texts = isset(self::TEXTS[$language]) ? self::TEXTS[$language] : self::TEXTS['en'];
        return $texts[$i];
    }
}
