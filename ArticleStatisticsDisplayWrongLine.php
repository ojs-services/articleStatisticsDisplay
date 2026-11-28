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
 *
 *  If this package came in through "Upgrade", OJS 3.3 recorded version 2.x
 *  for the plugin and would then refuse the OJS 3.3 package (1.x) as a
 *  downgrade. The placeholder removes those 2.x rows of this plugin from the
 *  versions table and makes the newest 1.x row current again (or records
 *  1.0.0.0 when the site never had a 1.x), so "delete, then upload the
 *  OJS 3.3 package" works.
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

    public function register($category, $path, $mainContextId = null)
    {
        $success = parent::register($category, $path, $mainContextId);
        if ($success) {
            $this->restoreVersionRecord();
        }
        return $success;
    }

    /**
     * Drop this plugin's 2.x rows (the OJS 3.4-3.5 line; the OJS 3.3 line is
     * 1.x) from the versions table and make the newest 1.x row current again
     * (1.0.0.0 when there is none). Runs only while the current row is 2.x;
     * every query is limited to
     * product_type 'plugins.generic' and product 'articleStatisticsDisplay'.
     */
    private function restoreVersionRecord()
    {
        $type = 'plugins.generic';
        $product = 'articleStatisticsDisplay';
        try {
            $versionDao = DAORegistry::getDAO('VersionDAO'); // tara-yoksay: P04 runs only on OJS 3.3
            $current = $versionDao->getCurrentVersion($type, $product, true);
            if (!$current || $current->getMajor() < 2) {
                return;
            }
            $versionDao->update(
                'DELETE FROM versions WHERE product_type = ? AND product = ? AND major >= 2',
                [$type, $product]
            );
            $history = $versionDao->getVersionHistory($type, $product);
            $previous = array_shift($history);
            if ($previous) {
                // The OJS 3.3 version the site had before: current again.
                $versionDao->update(
                    'UPDATE versions SET current = 1 WHERE product_type = ? AND product = ? AND major = ? AND minor = ? AND revision = ? AND build = ?',
                    [$type, $product, $previous->getMajor(), $previous->getMinor(), $previous->getRevision(), $previous->getBuild()]
                );
            } else {
                // Never had an OJS 3.3 version: record 1.0.0.0, lower than
                // any real 1.x. OJS 3.3 can only delete a plugin that has a
                // current row, and then installs the OJS 3.3 package as newer.
                $versionDao->insertVersion(new Version( // tara-yoksay: P04 runs only on OJS 3.3
                    1, 0, 0, 0, Core::getCurrentDate(), 1, $type, $product, // tara-yoksay: P04 runs only on OJS 3.3
                    $current->getProductClassName(), $current->getLazyLoad(), $current->getSitewide()
                ), true);
            }
        } catch (\Throwable $e) {
            error_log('articleStatisticsDisplay (wrong package): could not restore the version record: ' . $e->getMessage());
        }
    }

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

    // Shown as off in the plugin list (nothing runs); the saved "enabled"
    // setting is left as it is for the right package.
    public function getEnabled($contextId = null)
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
