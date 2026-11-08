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
 * Theme lookups try the selectors that worked in 1.2.4 first and only fall
 * through to newer ones (e.g. PKP Immersion, added in 1.2.5) when those find
 * nothing, so themes that already worked keep exactly the same placement.
 */

(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        var settings = window.asdSettings || { position: 'underTitle', style: 'badge' };
        
        // Handle article detail page
        positionStats(settings.position);
        
        // Handle summary/list views - move stats next to galley buttons
        moveSummaryStatsToGalleys();
    });

    /**
     * Move summary stats next to galley buttons in list views
     * Handles different theme structures intelligently
     */
    function moveSummaryStatsToGalleys() {
        var summaryStats = document.querySelectorAll('.asd-stats-summary');
        
        summaryStats.forEach(function(statsEl) {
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
            var galleyLinks = articleContainer.querySelectorAll('.obj_galley_link, a.galley-link, a.galley_link, .btn.galley-link, a[href*="/article/view/"][href*="/galley/"], a[href*="view"][class*="galley"]');
            if (galleyLinks.length > 0) {
                var lastGalley = galleyLinks[galleyLinks.length - 1];
                var parent = lastGalley.parentElement;
                
                // If parent is li, go up one more level
                if (parent.tagName === 'LI') {
                    parent = parent.parentElement;
                }
                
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

            // Fallback: just show in place
            statsEl.classList.add('asd-moved');
        });
    }

    /**
     * Insert node right after ref (works for element and text node refs)
     */
    function insertAfter(node, ref) {
        if (!ref || !ref.parentNode || node === ref) return;
        ref.parentNode.insertBefore(node, ref.nextSibling);
    }

    /**
     * Find the article detail container
     */
    function findArticleContainer() {
        // 1.2.4 lookup, unchanged (first match in document order)
        var el = document.querySelector('.obj_article_details, .article-details, .article_details');
        if (el) return el;

        // Newer themes, tried one by one
        var fallbacks = [
            '.article-page'        // Immersion (PKP)
        ];
        for (var i = 0; i < fallbacks.length; i++) {
            el = document.querySelector(fallbacks[i]);
            if (el) return el;
        }
        return null;
    }

    /**
     * Position stats based on selected option (for detail page)
     */
    function positionStats(position) {
        var statsContainer = document.querySelector('.asd-stats-detail');
        if (!statsContainer) return;
        
        var articlePage = findArticleContainer();
        if (!articlePage) return;
        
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
                var sidebar = findSidebarElement(articlePage);
                if (sidebar) {
                    // Add vertical class for sidebar display
                    statsContainer.classList.add('asd-vertical');
                    
                    // Create a wrapper for sidebar
                    var wrapper = document.createElement('div');
                    wrapper.className = 'item asd-sidebar-item';
                    wrapper.appendChild(statsContainer);
                    
                    // Try to find galley element to insert after
                    var galleyEl = findGalleyInSidebar(sidebar);
                    if (galleyEl) {
                        // Insert after galley
                        if (galleyEl.nextSibling) {
                            galleyEl.parentNode.insertBefore(wrapper, galleyEl.nextSibling);
                        } else {
                            galleyEl.parentNode.appendChild(wrapper);
                        }
                    } else if (sidebar.classList.contains('article-sidebar') && directChild(sidebar, 'FIGURE')) {
                        // Immersion: no galleys in the sidebar - go right after the cover image
                        insertAfter(wrapper, directChild(sidebar, 'FIGURE'));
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
        
        for (var i = 0; i < selectors.length; i++) {
            var el = document.querySelector(selectors[i]);
            if (el) return el;
        }
        
        return articlePage.querySelector('h1, .title');
    }

    /**
     * Find abstract element
     */
    function findAbstractElement(articlePage) {
        var selectors = [
            '.obj_article_details .abstract',
            '.article-details .abstract',
            '.item.abstract',
            'section.abstract',
            '.abstract'
        ];
        
        for (var i = 0; i < selectors.length; i++) {
            var el = document.querySelector(selectors[i]);
            if (el) return el;
        }

        // Immersion (PKP): no wrapper - <h3 class="label">Abstract</h3> followed by the bare abstract HTML
        if (articlePage.classList.contains('article-page')) {
            return findImmersionAbstractEnd(articlePage);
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
        return el.nodeType === 1 && /^H[1-6]$/.test(el.tagName) && el.classList.contains('label');
    }

    function isAbstractBoundary(node) {
        if (node.nodeType !== 1) return false;
        if (isLabelHeading(node)) return true;
        var cl = node.classList;
        return cl.contains('references') || cl.contains('asd-stats') || cl.contains('item') ||
            node.tagName === 'SECTION' || node.tagName === 'ASIDE' || node.tagName === 'SCRIPT';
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

    /**
     * Find sidebar element and insert after galleys
     */
    function findSidebarElement(articlePage) {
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
        
        var sidebar = null;
        for (var i = 0; i < selectors.length; i++) {
            var el = document.querySelector(selectors[i]);
            if (el) {
                sidebar = el;
                break;
            }
        }
        
        if (!sidebar) {
            // Fallback: try to find sidebar by structure
            var mainContent = document.querySelector('.obj_article_details .main_entry, .article-details .main');
            if (mainContent && mainContent.nextElementSibling) {
                sidebar = mainContent.nextElementSibling;
            }
        }
        
        return sidebar;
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
        
        for (var i = 0; i < galleySelectors.length; i++) {
            var el = sidebar.querySelector(galleySelectors[i]);
            if (el) return el;
        }
        
        // Try to find by PDF link
        var pdfLink = sidebar.querySelector('a[href*="/galley/"], .obj_galley_link');
        if (pdfLink) {
            return pdfLink.closest('.item') || pdfLink.parentElement;
        }
        
        return null;
    }

})();
