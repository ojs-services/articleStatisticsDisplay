/**
 * Article Statistics Display Plugin - Main JavaScript
 *
 * Copyright (c) 2026 Kerim Sarıgül
 * Distributed under the GNU GPL v3.
 *
 * Positions stats in three locations:
 * 1. Under title (horizontal)
 * 2. Under abstract (horizontal)
 * 3. Article sidebar (vertical - each stat on its own line)
 *
 * Also handles summary view: moves stats next to galley buttons
 *
 * Every lookup runs in three layers:
 *   1. the selectors of 1.2.4 / 1.2.5, unchanged and in the same order, so
 *      themes that already worked keep exactly the same placement;
 *   2. known theme structures (PKP Immersion, Pragma, Health Sciences,
 *      Bootstrap3, Gopher);
 *   3. generic rules for any other theme: the page's main heading, the
 *      heading that reads like the core "Abstract" label, an aside column,
 *      and galley links recognised by their address.
 * When nothing is found the box stays where the theme printed it (the
 * theme's plugin area), which is always a valid place.
 */

(function() {
    'use strict';

    var settings = window.asdSettings || { position: 'underAbstract', style: 'badge' };
    var theme = String(settings.theme || '').toLowerCase();

    // Our own themes lay out plugin output themselves: keep the 1.2.4 behaviour there.
    var OWN_THEMES = ['atlas', 'axis', 'aves', 'caleo', 'galata', 'journalplus', 'nivo', 'pampas'];
    var useGeneric = OWN_THEMES.indexOf(theme) === -1;

    document.addEventListener('DOMContentLoaded', function() {
        // Handle article detail page
        positionStats(settings.position);

        // Handle summary/list views - move stats next to galley buttons
        moveSummaryStatsToGalleys();
    });

    /* ------------------------------------------------------------------
     * Small helpers
     * ------------------------------------------------------------------ */

    /**
     * Insert node right after ref (works for element and text node refs)
     */
    function insertAfter(node, ref) {
        if (!ref || !ref.parentNode || node === ref) return;
        ref.parentNode.insertBefore(node, ref.nextSibling);
    }

    /**
     * First element matching one of the selectors, tried in order
     */
    function firstMatch(selectors, root) {
        root = root || document;
        for (var i = 0; i < selectors.length; i++) {
            var el = root.querySelector(selectors[i]);
            if (el) return el;
        }
        return null;
    }

    /**
     * First direct child with the given tag name
     */
    function directChild(parent, tagName) {
        var kids = parent.children;
        for (var i = 0; i < kids.length; i++) {
            if (kids[i].tagName === tagName) return kids[i];
        }
        return null;
    }

    function normalize(text) {
        return String(text || '').replace(/\s+/g, ' ').replace(/[:\s]+$/, '').trim().toLowerCase();
    }

    function isHeading(el) {
        return el && el.nodeType === 1 && /^H[1-6]$/.test(el.tagName);
    }

    /**
     * Galley links are recognised by their address, whatever the theme calls
     * them: .../article/view/<article>/<galley> or .../article/download/...
     */
    var GALLEY_HREF = /\/article\/(view|download)\/[^\/?#]+\/[^\/?#]+/;

    function galleyLinks(root) {
        var links = root.querySelectorAll('a[href]');
        var found = [];
        for (var i = 0; i < links.length; i++) {
            if (GALLEY_HREF.test(links[i].getAttribute('href'))) found.push(links[i]);
        }
        return found;
    }

    /* ------------------------------------------------------------------
     * Summary / list views (issue TOC, homepage, search)
     * ------------------------------------------------------------------ */

    /**
     * Move summary stats next to galley buttons in list views
     * Handles different theme structures intelligently
     */
    function moveSummaryStatsToGalleys() {
        var summaryStats = document.querySelectorAll('.asd-stats-summary');

        Array.prototype.forEach.call(summaryStats, function(statsEl) {
            // Find the parent article container - expanded selectors for more themes
            var articleContainer = statsEl.closest('.obj_article_summary, .article_summary, .article-summary, article, .media, .card, .article-item');
            if (!articleContainer) {
                articleContainer = statsEl.parentElement;
            }

            if (!articleContainer) {
                statsEl.classList.add('asd-moved');
                return;
            }

            // Strategy 1: Find galleys_links ul (Default/Manuscript theme)
            var galleysUl = articleContainer.querySelector('ul.galleys_links, .galleys_links');
            if (galleysUl && galleysUl.tagName === 'UL') {
                var li = document.createElement('li');
                li.style.display = 'inline';
                li.appendChild(statsEl);
                galleysUl.appendChild(li);
                statsEl.classList.add('asd-moved');
                return;
            }

            // Strategy 2: Find btn-group (Bootstrap theme)
            var btnGroup = articleContainer.querySelector('.btn-group');
            if (btnGroup) {
                // Insert after btn-group, not inside
                if (btnGroup.nextSibling) {
                    btnGroup.parentNode.insertBefore(statsEl, btnGroup.nextSibling);
                } else {
                    btnGroup.parentNode.appendChild(statsEl);
                }
                statsEl.style.marginLeft = '8px';
                statsEl.classList.add('asd-moved');
                return;
            }

            // Strategy 3: Find article-summary-galleys (Health Science theme)
            var healthScienceGalleys = articleContainer.querySelector('.article-summary-galleys');
            if (healthScienceGalleys) {
                healthScienceGalleys.appendChild(statsEl);
                statsEl.style.marginLeft = '8px';
                statsEl.style.display = 'inline-block';
                statsEl.classList.add('asd-moved');
                return;
            }

            // Strategy 4: Find other galley containers
            var galleyContainers = articleContainer.querySelectorAll('.galleys, .galley-links, .galley_links, .entry_details .galleys, .download-links');
            if (galleyContainers.length > 0) {
                var container = galleyContainers[0];
                container.appendChild(statsEl);
                statsEl.style.marginLeft = '8px';
                statsEl.classList.add('asd-moved');
                return;
            }

            // Strategy 5: Find last galley link and insert after
            var galleyLinkEls = articleContainer.querySelectorAll('.obj_galley_link, a.galley-link, a.galley_link, .btn.galley-link, a[href*="/article/view/"][href*="/galley/"], a[href*="view"][class*="galley"]');
            if (galleyLinkEls.length > 0) {
                var lastGalley = galleyLinkEls[galleyLinkEls.length - 1];

                // Insert after the last galley or its container
                if (lastGalley.nextSibling) {
                    lastGalley.parentNode.insertBefore(statsEl, lastGalley.nextSibling);
                } else {
                    lastGalley.parentNode.appendChild(statsEl);
                }
                statsEl.style.marginLeft = '8px';
                statsEl.classList.add('asd-moved');
                return;
            }

            // Strategy 6: Immersion theme (PKP) - <ul class="article__btn-group">
            var immersionGalleys = articleContainer.querySelector('ul.article__btn-group');
            if (immersionGalleys) {
                var immersionLi = document.createElement('li');
                immersionLi.className = 'asd-galley-item';
                immersionLi.appendChild(statsEl);
                immersionGalleys.appendChild(immersionLi);
                statsEl.classList.add('asd-moved');
                return;
            }

            // Strategy 7: Immersion article without galleys - the hook output
            // sits loose in the grid row, so move it under the title instead
            var immersionTitle = articleContainer.querySelector('.article__title');
            if (immersionTitle && statsEl.parentElement && statsEl.parentElement.classList.contains('row')) {
                insertAfter(statsEl, immersionTitle);
                statsEl.classList.add('asd-under-title');
                statsEl.classList.add('asd-moved');
                return;
            }

            // Strategy 8 (any other theme, e.g. Pragma): galley links recognised
            // by their address. Lists get a new item; bare links get the box after them.
            if (useGeneric) {
                var links = galleyLinks(articleContainer);
                if (links.length > 0) {
                    var last = links[links.length - 1];
                    var item = last.parentElement && last.parentElement.tagName === 'LI' ? last.parentElement : null;
                    if (item && item.parentElement) {
                        var newItem = document.createElement(item.tagName);
                        newItem.className = 'asd-galley-item';
                        newItem.appendChild(statsEl);
                        item.parentElement.appendChild(newItem);
                    } else {
                        insertAfter(statsEl, last);
                        statsEl.classList.add('asd-after-galley');
                    }
                    statsEl.classList.add('asd-moved');
                    return;
                }
            }

            // Fallback: just show in place
            statsEl.classList.add('asd-moved');
        });
    }

    /* ------------------------------------------------------------------
     * Article page
     * ------------------------------------------------------------------ */

    /**
     * Find the article detail container.
     * Returns {el, legacy}: legacy = found by the 1.2.4 lookup.
     */
    function findArticleContainer() {
        // 1.2.4 lookup, unchanged (first match in document order)
        var el = document.querySelector('.obj_article_details, .article-details, .article_details');
        if (el) return { el: el, legacy: true };

        // Newer themes, tried one by one
        el = firstMatch([
            '.article-page'        // Immersion (PKP)
        ]);
        if (el) return { el: el, legacy: false };

        if (!useGeneric) return null;

        el = firstMatch([
            '#mainArticleContent', // Pragma, Health Sciences
            theme === 'gopher' ? 'article.container' : '#asd-none',
            '.pkp_structure_main',
            'main',
            '[role="main"]'
        ]);
        if (el && el.id === 'mainArticleContent') {
            // Pragma: the title is in the header just before this row
            el = el.parentElement || el;
        }
        return el ? { el: el, legacy: false } : null;
    }

    /**
     * Position stats based on selected option (for detail page)
     */
    function positionStats(position) {
        var statsContainer = document.querySelector('.asd-stats-detail');
        if (!statsContainer) return;

        var found = findArticleContainer();
        if (!found) return;
        var articlePage = found.el;

        var targetElement = null;

        switch (position) {
            case 'underTitle':
                targetElement = findTitleElement(articlePage);
                if (targetElement) {
                    targetElement.parentNode.insertBefore(statsContainer, targetElement.nextSibling);
                    statsContainer.style.marginTop = '15px';
                    statsContainer.style.marginBottom = '20px';
                    statsContainer.classList.remove('asd-vertical');
                }
                break;

            case 'underAbstract':
                targetElement = findAbstractElement(articlePage);
                if (targetElement) {
                    insertAfter(statsContainer, targetElement);
                    statsContainer.style.marginTop = '20px';
                    statsContainer.classList.remove('asd-vertical');
                }
                break;

            case 'sidebar':
                var sidebarInfo = findSidebarElement(articlePage, found.legacy);
                if (sidebarInfo) {
                    var sidebar = sidebarInfo.el;
                    // Add vertical class for sidebar display
                    statsContainer.classList.add('asd-vertical');

                    // Create a wrapper for sidebar
                    var wrapper = document.createElement('div');
                    wrapper.className = 'item asd-sidebar-item';
                    wrapper.appendChild(statsContainer);

                    // Try to find galley element to insert after
                    var galleyEl = findGalleyInSidebar(sidebar);
                    var cover = (!sidebarInfo.legacy || sidebar.classList.contains('article-sidebar')) ? findSidebarCover(sidebar) : null;
                    if (galleyEl) {
                        // Insert after galley
                        if (galleyEl.nextSibling) {
                            galleyEl.parentNode.insertBefore(wrapper, galleyEl.nextSibling);
                        } else {
                            galleyEl.parentNode.appendChild(wrapper);
                        }
                    } else if (cover) {
                        // No galleys in the sidebar - go right after the cover image
                        insertAfter(wrapper, cover);
                    } else {
                        // Fallback: insert at beginning
                        var firstItem = sidebar.querySelector('.item, .block');
                        if (firstItem) {
                            // firstItem may be nested deeper than the sidebar itself
                            firstItem.parentNode.insertBefore(wrapper, firstItem);
                        } else {
                            sidebar.insertBefore(wrapper, sidebar.firstChild);
                        }
                    }
                }
                break;
        }
    }

    /**
     * Find title element
     */
    function findTitleElement(articlePage) {
        var selectors = [
            '.obj_article_details .page_title',
            '.article-details h1',
            'h1.page_title',
            '.page_title',
            '.article-page .article-page__title'   // Immersion (PKP)
        ];

        var el = firstMatch(selectors);
        if (el) return el;

        if (useGeneric) {
            el = firstMatch([
                'h1.main__title',                     // Pragma
                '.col-xxl-9 > h2:first-of-type'       // Gopher (title is an h2)
            ]);
            if (el) return el;
        }

        return articlePage.querySelector('h1, .title');
    }

    /**
     * Find abstract element (the stats go right after it)
     */
    function findAbstractElement(articlePage) {
        var selectors = [
            '.obj_article_details .abstract',
            '.article-details .abstract',
            '.item.abstract',
            'section.abstract',
            '.abstract'
        ];

        var el = firstMatch(selectors);
        if (el) return el;

        el = firstMatch([
            '.article-page__abstract',            // Immersion 3.5
            '.article-details-abstract',          // Health Sciences
            '.article-details #summary'           // Bootstrap3
        ]);
        if (el) return el;

        // Immersion (PKP) 3.3/3.4: no wrapper - <h3 class="label">Abstract</h3> followed by the bare abstract HTML
        if (articlePage.classList.contains('article-page')) {
            return findImmersionAbstractEnd(articlePage);
        }

        if (useGeneric) {
            return findAbstractByHeading(articlePage);
        }

        return null;
    }

    /**
     * Immersion: return the last node of the abstract (insert after it).
     * The abstract heading is the first "h? .label" child that is not the
     * References heading (that one is followed by .references).
     * With no abstract, return the meta block, where the abstract would be.
     */
    function findImmersionAbstractEnd(articlePage) {
        var heading = null;
        var lastMeta = null;
        var kids = articlePage.children;

        for (var i = 0; i < kids.length; i++) {
            var kid = kids[i];
            if (kid.classList.contains('article-page__meta')) {
                lastMeta = kid;
            }
            if (isLabelHeading(kid)) {
                var next = kid.nextElementSibling;
                if (next && next.classList.contains('references')) continue;
                heading = kid;
                break;
            }
        }

        if (!heading) return lastMeta;

        // Walk text and element nodes until the next section starts
        var node = heading;
        while (node.nextSibling && !isAbstractBoundary(node.nextSibling)) {
            node = node.nextSibling;
        }
        return node;
    }

    function isLabelHeading(el) {
        return isHeading(el) && el.classList.contains('label');
    }

    function isAbstractBoundary(node) {
        if (node.nodeType !== 1) return false;
        if (isLabelHeading(node)) return true;
        var cl = node.classList;
        return cl.contains('references') || cl.contains('asd-stats') || cl.contains('item') ||
            node.tagName === 'SECTION' || node.tagName === 'ASIDE' || node.tagName === 'SCRIPT';
    }

    /**
     * Any theme: the heading whose text is the core "Abstract" label.
     * If the heading opens its own block (section/div), that block is the
     * abstract; otherwise the abstract is the bare HTML after the heading,
     * up to the next heading, rule or plugin output.
     */
    function findAbstractByHeading(articlePage) {
        var label = normalize(settings.abstractLabel || 'Abstract');
        if (!label) return null;
        var headings = articlePage.querySelectorAll('h2, h3, h4, h5');
        var heading = null;
        for (var i = 0; i < headings.length; i++) {
            if (normalize(headings[i].textContent) === label) {
                heading = headings[i];
                break;
            }
        }
        if (!heading) return null;

        var parent = heading.parentElement;
        if (parent && parent !== articlePage && parent.firstElementChild === heading &&
            (parent.tagName === 'SECTION' || parent.tagName === 'DIV') && !parent.querySelector('.asd-stats')) {
            return parent;
        }

        var node = heading;
        while (node.nextSibling) {
            var next = node.nextSibling;
            if (next.nodeType === 1 && (isHeading(next) || next.tagName === 'HR' || next.tagName === 'SECTION' ||
                next.tagName === 'ASIDE' || next.tagName === 'SCRIPT' || next.classList.contains('asd-stats'))) {
                break;
            }
            node = next;
        }
        return node;
    }

    /**
     * Find sidebar element. Returns {el, legacy}.
     */
    function findSidebarElement(articlePage, legacyContainer) {
        var selectors = [
            '.article_sidebar',
            '.article-sidebar',
            '.sidebar',
            '.obj_article_details .entry_details',
            '.entry_details',
            '.article-details aside',
            'aside.sidebar',
            '.col-md-4',  // Bootstrap sidebar column
            '.pkp_structure_sidebar'
        ];

        var el;
        if (legacyContainer) {
            el = firstMatch(selectors);
            if (el) return { el: el, legacy: true };

            // Fallback: try to find sidebar by structure
            var mainContent = document.querySelector('.obj_article_details .main_entry, .article-details .main');
            if (mainContent && mainContent.nextElementSibling) {
                return { el: mainContent.nextElementSibling, legacy: true };
            }
        } else {
            // Immersion was the only theme reaching this point in 1.2.5
            el = document.querySelector('.article-sidebar');
            if (el) return { el: el, legacy: true };
        }

        if (!useGeneric) return null;

        el = firstMatch([
            '.article-details-sidebar',           // Health Sciences
            '#mainArticleContent > aside',        // Pragma
            '.sidebar-left'                       // Gopher
        ]);
        if (!el) {
            // Any aside column next to the article (not the site-wide sidebar)
            var asides = articlePage.querySelectorAll('aside');
            for (var i = 0; i < asides.length; i++) {
                if (!asides[i].closest('.pkp_structure_sidebar, header, footer, nav')) {
                    el = asides[i];
                    break;
                }
            }
        }
        return el ? { el: el, legacy: false } : null;
    }

    /**
     * Find galley element in sidebar to insert after
     */
    function findGalleyInSidebar(sidebar) {
        var galleySelectors = [
            '.item.galleys',
            '.galleys',
            '.galley-links',
            '.download'
        ];

        var el = firstMatch(galleySelectors, sidebar);
        if (el) return el;

        // Try to find by PDF link
        var pdfLink = sidebar.querySelector('a[href*="/galley/"], .obj_galley_link');
        if (pdfLink) {
            return pdfLink.closest('.item') || pdfLink.parentElement;
        }

        if (useGeneric) {
            // Galley buttons recognised by their address (e.g. Gopher); only
            // when they are visible - some themes keep a mobile-only copy here.
            var links = galleyLinks(sidebar);
            if (links.length > 0) {
                var last = links[links.length - 1];
                if (last.offsetParent !== null) {
                    // The sidebar's own block that holds the link
                    var block = last;
                    while (block.parentElement && block.parentElement !== sidebar) {
                        block = block.parentElement;
                    }
                    return block;
                }
            }
        }

        return null;
    }

    /**
     * Cover image block at the top of a sidebar (figure, or a block whose
     * class names a cover), if any
     */
    function findSidebarCover(sidebar) {
        var kids = sidebar.children;
        for (var i = 0; i < kids.length && i < 3; i++) {
            var kid = kids[i];
            if (kid.tagName === 'FIGURE' || /cover/i.test(kid.className || '')) return kid;
        }
        return directChild(sidebar, 'FIGURE');
    }

})();
