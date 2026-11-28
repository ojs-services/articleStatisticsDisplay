<?php
/**
 * @file plugins/generic/articleStatisticsDisplay/ArticleStatisticsDisplayWrongLine.php
 *
 * Copyright (c) 2026 Kerim Sarıgül
 * Distributed under the GNU GPL v3.
 *
 * @class ArticleStatisticsDisplayPlugin
 * @brief Placeholder that index.php loads instead of the plugin when this
 *  OJS 3.4-3.5 package sits in OJS 3.3 (wrong package uploaded). It adds no
 *  hooks and cannot be enabled; the plugin list says what to do, and the
 *  plugin can be deleted there. Its texts are inline: the locale folders of
 *  this package use the OJS 3.4 names. This file runs only on OJS 3.3, so it
 *  uses the OJS 3.3 class names.
 */

// tara-yoksay: P06 runs only on OJS 3.3, where core classes have no namespace
if (!class_exists('GenericPlugin', false)) {
    import('lib.pkp.classes.plugins.GenericPlugin'); // tara-yoksay: P04 runs only on OJS 3.3
}

class ArticleStatisticsDisplayPlugin extends GenericPlugin
{
    /** @var array language => [name, description] */
    public const TEXTS = [
        'en' => [
            'Article Statistics Display: wrong package',
            'This copy of Article Statistics Display is the package for OJS 3.4 and 3.5 and does not run on OJS 3.3. Delete it here, then upload the articleStatisticsDisplay package for OJS 3.3 (file name starting with articleStatisticsDisplay-ojs3.3) with "Upload A New Plugin". The settings stay.',
        ],
        'tr' => [
            'Makale İstatistik Gösterimi: yanlış paket',
            'Bu Makale İstatistik Gösterimi kopyası OJS 3.4 ve 3.5 paketidir, OJS 3.3\'te çalışmaz. Burada silin, ardından OJS 3.3 paketini (dosya adı articleStatisticsDisplay-ojs3.3 ile başlar) "Yeni Bir Eklenti Yükle" ile yükleyin. Ayarlar korunur.',
        ],
    ];

    public function getDisplayName()
    {
        return $this->text(0);
    }

    public function getDescription()
    {
        return $this->text(1);
    }

    public function getCanEnable()
    {
        return false;
    }

    public function isSitePlugin()
    {
        return false;
    }

    private function text($i)
    {
        $locale = 'en';
        // tara-yoksay: P06 runs only on OJS 3.3, where core classes have no namespace
        if (class_exists('AppLocale', false)) {
            $locale = (string) AppLocale::getLocale(); // tara-yoksay: P04 runs only on OJS 3.3
        }
        $language = substr($locale, 0, 2);
        $texts = isset(self::TEXTS[$language]) ? self::TEXTS[$language] : self::TEXTS['en'];
        return $texts[$i];
    }
}
