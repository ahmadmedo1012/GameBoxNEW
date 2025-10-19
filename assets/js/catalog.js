/**
 * Catalog Page - Modern JavaScript
 * Fast, smooth, professional interactions
 * Compatible with older browsers
 */

(function() {
    'use strict';

    // Initialize on DOM ready
    document.addEventListener('DOMContentLoaded', init);

    function init() {
        initSearch();
        initFilters();
        initModal();
        initOrderButtons();
        initPlatformAccordions();
        initScrollAnimations();
        initPerformanceMonitoring();
    }

    // ===== Search Functionality =====
    function initSearch() {
        const searchInput = document.getElementById('search-input');
        const searchBtn = document.getElementById('search-btn');

        if (!searchInput) return;

        // Debounced search
        const debouncedSearch = debounce(function() {
            const query = searchInput.value.trim();
            if (query.length >= 2) {
                performSearch(query);
            } else {
                showAllServices();
            }
        }, 300);

        searchInput.addEventListener('input', debouncedSearch);

        if (searchBtn) {
            searchBtn.addEventListener('click', function() {
                performSearch(searchInput.value.trim());
            });
        }
    }

    function performSearch(query) {
        const serviceCards = document.querySelectorAll('.service-card');
        const serviceGroups = document.querySelectorAll('.service-group');
        const platformSections = document.querySelectorAll('.platform-section');

        let visibleCount = 0;
        let resultsByPlatform = {};

        // Show loading state with enhanced feedback
        showSearchLoading(true);

        // Use requestAnimationFrame for better performance
        requestAnimationFrame(() => {
        serviceCards.forEach(card => {
            const title = card.querySelector('.service-title');
            const desc = card.querySelector('.service-desc');

            if (title && desc) {
                const titleText = title.textContent.toLowerCase();
                const descText = desc.textContent.toLowerCase();
                const searchQuery = query.toLowerCase();

                    // Enhanced search: check title, description, and platform/type
                    const platformSection = card.closest('.platform-section');
                    const serviceGroup = card.closest('.service-group');
                    const platformTitle = platformSection ? platformSection.querySelector('.platform-title') : null;
                    const serviceTypeBadge = serviceGroup ? serviceGroup.querySelector('.service-type-badge') : null;

                    const isMatch = titleText.includes(searchQuery) ||
                                   descText.includes(searchQuery) ||
                                   (platformTitle && platformTitle.textContent.toLowerCase().includes(searchQuery)) ||
                                   (serviceTypeBadge && serviceTypeBadge.textContent.toLowerCase().includes(searchQuery));

                if (isMatch) {
                    card.style.display = 'block';
                    visibleCount++;

                        // Track results by platform for better organization
                        const platformTitleElement = platformSection ? platformSection.querySelector('.platform-title') : null;
                        const platformTitle = platformTitleElement ? platformTitleElement.textContent : 'أخرى';
                        if (!resultsByPlatform[platformTitle]) {
                            resultsByPlatform[platformTitle] = 0;
                        }
                        resultsByPlatform[platformTitle]++;
                } else {
                    card.style.display = 'none';
                }
            }
        });

            // Hide empty groups and sections more efficiently
            hideEmptyGroups();

            // Show enhanced search results with platform breakdown
            if (visibleCount > 0) {
                showEnhancedSearchResults(query, visibleCount, resultsByPlatform);
            } else {
                showNoResults(query);
            }

        updateResultsCount(visibleCount);
            showSearchLoading(false);

            // Scroll to results for better UX
            if (query.length > 0) {
                const firstVisibleCard = document.querySelector('.service-card[style*="block"]');
                if (firstVisibleCard) {
                    firstVisibleCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    }

    function showAllServices() {
        const serviceCards = document.querySelectorAll('.service-card');
        serviceCards.forEach(card => {
            card.style.display = 'block';
        });
        updateResultsCount(serviceCards.length);
    }

    function updateResultsCount(count) {
        const resultsInfo = document.querySelector('.results-info');
        if (resultsInfo) {
            const resultsCount = resultsInfo.querySelector('.results-count');
            if (resultsCount) {
                resultsCount.textContent = `عرض ${count} من الخدمات`;
            }
        }
    }

    function showSearchLoading(show) {
        const searchBtn = document.getElementById('search-btn');
        if (show) {
            searchBtn.innerHTML = '<span class="search-icon">⏳</span>';
            searchBtn.disabled = true;
        } else {
            searchBtn.innerHTML = '<span class="search-icon">🔍</span>';
            searchBtn.disabled = false;
        }
    }

    function hideEmptyGroups() {
        const serviceGroups = document.querySelectorAll('.service-group');
        serviceGroups.forEach(group => {
            const visibleCards = group.querySelectorAll('.service-card[style*="block"]');
            if (visibleCards.length === 0) {
                group.style.display = 'none';
            } else {
                group.style.display = 'block';
            }
        });

        const platformSections = document.querySelectorAll('.platform-section');
        platformSections.forEach(section => {
            const visibleGroups = section.querySelectorAll('.service-group[style*="block"]');
            if (visibleGroups.length === 0) {
                section.style.display = 'none';
            } else {
                section.style.display = 'block';
            }
        });
    }

    function showSearchResults(query, count) {
        // Remove any existing search result messages
        const existingMessage = document.querySelector('.search-results-message');
        if (existingMessage) {
            existingMessage.remove();
        }

        // Add search results message at the top of services section
        const servicesSection = document.querySelector('.services-section');
        if (servicesSection) {
            const message = document.createElement('div');
            message.className = 'search-results-message';
            message.innerHTML = `
                <div class="search-results-header">
                    <span class="search-results-icon">🔍</span>
                    <span class="search-results-text">تم العثور على <strong>${count}</strong> خدمة للبحث عن "<strong>${query}</strong>"</span>
                    <button class="clear-search-btn" onclick="clearSearch()">مسح البحث</button>
                </div>
            `;
            servicesSection.insertBefore(message, servicesSection.firstChild);
        }
    }

    function showEnhancedSearchResults(query, count, resultsByPlatform) {
        // Remove any existing search result messages
        const existingMessage = document.querySelector('.search-results-message');
        if (existingMessage) {
            existingMessage.remove();
        }

        // Create enhanced results breakdown
        let platformBreakdown = '';
        if (Object.keys(resultsByPlatform).length > 0) {
            platformBreakdown = '<div class="platform-breakdown">';
            Object.entries(resultsByPlatform).forEach(([platform, count]) => {
                platformBreakdown += `<span class="platform-result">${platform}: ${count} خدمة</span>`;
            });
            platformBreakdown += '</div>';
        }

        // Add enhanced search results message at the top of services section
        const servicesSection = document.querySelector('.services-section');
        if (servicesSection) {
            const message = document.createElement('div');
            message.className = 'search-results-message enhanced';
            message.innerHTML = `
                <div class="search-results-header">
                    <span class="search-results-icon">🔍</span>
                    <div class="search-results-content">
                        <span class="search-results-text">تم العثور على <strong>${count}</strong> خدمة للبحث عن "<strong>${query}</strong>"</span>
                        ${platformBreakdown}
                    </div>
                    <button class="clear-search-btn" onclick="clearSearch()">مسح البحث</button>
                </div>
            `;
            servicesSection.insertBefore(message, servicesSection.firstChild);
        }
    }

    function showNoResults(query) {
        // Remove any existing messages
        const existingMessage = document.querySelector('.search-results-message, .no-results-message');
        if (existingMessage) {
            existingMessage.remove();
        }

        const servicesSection = document.querySelector('.services-section');
        if (servicesSection) {
            const message = document.createElement('div');
            message.className = 'no-results-message';
            message.innerHTML = `
                <div class="no-results-content">
                    <div class="no-results-icon">🔍</div>
                    <h3 class="no-results-title">لا توجد نتائج للبحث</h3>
                    <p class="no-results-text">لم نجد خدمات تطابق بحثك عن "<strong>${query}</strong>". جرب كلمات مختلفة أو تصفح جميع الخدمات.</p>
                    <div class="no-results-actions">
                        <button class="btn btn-primary" onclick="clearSearch()">عرض جميع الخدمات</button>
                        <button class="btn btn-secondary" onclick="suggestSearch()">اقتراحات بحث</button>
                    </div>
                </div>
            `;
            servicesSection.innerHTML = '';
            servicesSection.appendChild(message);
        }
    }

    function clearSearch() {
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            searchInput.value = '';
            showAllServices();

            // Remove search result messages
            const messages = document.querySelectorAll('.search-results-message, .no-results-message');
            messages.forEach(message => message.remove());

            // Show all groups
            const serviceGroups = document.querySelectorAll('.service-group');
            serviceGroups.forEach(group => {
                group.style.display = 'block';
            });

            const platformSections = document.querySelectorAll('.platform-section');
            platformSections.forEach(section => {
                section.style.display = 'block';
            });
        }
    }

    function suggestSearch() {
        const suggestions = [
            'متابعين إنستغرام',
            'لايكات تيك توك',
            'مشاهدات يوتيوب',
            'متابعين فيسبوك',
            'تعليقات إنستغرام'
        ];

        const randomSuggestion = suggestions[Math.floor(Math.random() * suggestions.length)];
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            searchInput.value = randomSuggestion;
            performSearch(randomSuggestion);
        }
    }

    // ===== Order Modal Utilities =====

    function formatPrice(price) {
        return parseFloat(price).toFixed(2);
    }

    function formatNumber(num) {
        return parseInt(num).toLocaleString('ar-LY');
    }

    function updateQuantityConstraints(min, max) {
        const quantityInput = document.getElementById('order-quantity');
        const quantityPerLineInput = document.getElementById('order-quantity-per-line');
        const minQuantityEl = document.getElementById('min-quantity');
        const maxQuantityEl = document.getElementById('max-quantity');
        const minQuantityMultipleEl = document.getElementById('min-quantity-multiple');
        const maxQuantityMultipleEl = document.getElementById('max-quantity-multiple');

        if (quantityInput) {
            quantityInput.setAttribute('min', min);
            quantityInput.setAttribute('max', max);
        }

        if (quantityPerLineInput) {
            quantityPerLineInput.setAttribute('min', min);
            quantityPerLineInput.setAttribute('max', max);
        }

        if (minQuantityEl) minQuantityEl.textContent = formatNumber(min);
        if (maxQuantityEl) maxQuantityEl.textContent = formatNumber(max);
        if (minQuantityMultipleEl) minQuantityMultipleEl.textContent = formatNumber(min);
        if (maxQuantityMultipleEl) maxQuantityMultipleEl.textContent = formatNumber(max);
    }

    function calculatePrice() {
        const modal = document.getElementById('order-modal');
        const serviceRate = parseFloat(modal && modal.dataset ? modal.dataset.serviceRate : null) || 0;
        const orderModeInput = document.getElementById('order-mode');
        const orderMode = orderModeInput ? orderModeInput.value : 'single';

        let totalPrice = 0;
        let breakdownText = '';

        if (orderMode === 'single') {
            const quantityInput = document.getElementById('order-quantity');
            const quantity = quantityInput ? parseInt(quantityInput.value) : 0;
            if (quantity > 0) {
                totalPrice = (quantity / 1000) * serviceRate;
                breakdownText = `${formatNumber(quantity)} وحدة × ${formatPrice(serviceRate / 1000)} لكل وحدة`;
            }
        } else {
            const targetsTextarea = document.getElementById('order-targets-multiple');
            const targetsText = targetsTextarea ? targetsTextarea.value : '';
            const targets = targetsText.split('\n').filter(target => target.trim());
            const quantityPerLineInput = document.getElementById('order-quantity-per-line');
            const quantityPerLine = quantityPerLineInput ? parseInt(quantityPerLineInput.value) : 0;

            if (targets.length > 0 && quantityPerLine > 0) {
                const totalQuantity = targets.length * quantityPerLine;
                totalPrice = (totalQuantity / 1000) * serviceRate;
                breakdownText = `${targets.length} رابط × ${formatNumber(quantityPerLine)} وحدة × ${formatPrice(serviceRate / 1000)} لكل وحدة`;
            }
        }

        // Update price display
        const priceEl = document.getElementById('calculated-price');
        if (priceEl) {
            priceEl.textContent = formatPrice(totalPrice) + ' LYD';
        }

        // Update breakdown
        const breakdownEl = document.getElementById('breakdown-text');
        if (breakdownEl) {
            breakdownEl.textContent = breakdownText;
        }
    }

    function initMultipleOrdersMode() {
        const toggle = document.getElementById('multiple-orders-toggle');
        const singleMode = document.getElementById('single-order-mode');
        const multipleMode = document.getElementById('multiple-orders-mode');
        const orderModeInput = document.getElementById('order-mode');
        const targetsTextarea = document.getElementById('order-targets-multiple');
        const quantityPerLineInput = document.getElementById('order-quantity-per-line');

        if (!toggle) return;

        toggle.addEventListener('change', function() {
            if (this.checked) {
                // Switch to multiple mode
                if (singleMode) singleMode.style.display = 'none';
                if (multipleMode) multipleMode.style.display = 'block';
                if (orderModeInput) orderModeInput.value = 'multiple';

                // Enable multiple mode inputs
                if (targetsTextarea) targetsTextarea.disabled = false;
                if (quantityPerLineInput) quantityPerLineInput.disabled = false;

                // Update lines count
                updateLinesCount();
            } else {
                // Switch to single mode
                if (singleMode) singleMode.style.display = 'block';
                if (multipleMode) multipleMode.style.display = 'none';
                if (orderModeInput) orderModeInput.value = 'single';

                // Disable multiple mode inputs
                if (targetsTextarea) targetsTextarea.disabled = true;
                if (quantityPerLineInput) quantityPerLineInput.disabled = true;
            }

            // Recalculate price
            setTimeout(() => calculatePrice(), 100);
        });

        // Update lines count when textarea changes
        if (targetsTextarea) {
            targetsTextarea.addEventListener('input', updateLinesCount);
        }

        // Calculate price when inputs change
        [targetsTextarea, quantityPerLineInput].forEach(input => {
            if (input) {
                input.addEventListener('input', debounce(calculatePrice, 300));
            }
        });

        // Also add listeners for single mode inputs
        const singleModeInputs = ['order-quantity'];
        singleModeInputs.forEach(id => {
            const input = document.getElementById(id);
            if (input) {
                input.addEventListener('input', debounce(calculatePrice, 300));
            }
        });
    }

    function updateLinesCount() {
        const targetsTextarea = document.getElementById('order-targets-multiple');
        const targetsText = targetsTextarea ? targetsTextarea.value : '';
        const targets = targetsText.split('\n').filter(target => target.trim());
        const linesCountEl = document.getElementById('lines-count');

        if (linesCountEl) {
            linesCountEl.textContent = `عدد الطلبات: ${targets.length}`;
        }
    }

    // ===== Enhanced Filter Functionality =====
    function initFilters() {
        const platformFilter = document.getElementById('platform-filter');
        const typeFilter = document.getElementById('type-filter');
        const sortFilter = document.getElementById('sort-filter');

        if (platformFilter) {
            platformFilter.addEventListener('change', applyFilters);
            platformFilter.addEventListener('dropdownChanged', handleDropdownChange);
        }

        if (typeFilter) {
            typeFilter.addEventListener('change', applyFilters);
            typeFilter.addEventListener('dropdownChanged', handleDropdownChange);
        }

        if (sortFilter) {
            sortFilter.addEventListener('change', applyFilters);
            sortFilter.addEventListener('dropdownChanged', handleDropdownChange);
        }

        // Add visual feedback for filter changes
        initFilterVisualFeedback();
    }

    function applyFilters() {
        const platformFilter = document.getElementById('platform-filter');
        const typeFilter = document.getElementById('type-filter');
        const sortFilter = document.getElementById('sort-filter');

        const platform = platformFilter ? platformFilter.value : 'all';
        const type = typeFilter ? typeFilter.value : 'all';
        const sort = sortFilter ? sortFilter.value : 'popular';

        // Update URL without page reload for better UX
        const params = new URLSearchParams(window.location.search);
        params.set('platform', platform);
        params.set('type', type);
        params.set('sort', sort);
        params.delete('page'); // Reset to first page

        // Update URL silently
        const newUrl = window.location.pathname + '?' + params.toString();
        window.history.replaceState({}, '', newUrl);

        // Show loading state
        showFilterLoading();

        // Use setTimeout to allow UI to update before reload
        setTimeout(() => {
        window.location.reload();
        }, 100);
    }

    function handleDropdownChange(e) {
        const { value, text, dropdownType } = e.detail;

        // Update filter badges or indicators
        updateFilterIndicator(dropdownType, text, value);

        // Auto-apply filters immediately for better UX
        applyFilters();
    }

    function initFilterVisualFeedback() {
        // Add visual indicators for active filters
        const filterControls = document.querySelector('.filter-controls');
        if (filterControls) {
            const activeFilters = document.createElement('div');
            activeFilters.className = 'active-filters';
            activeFilters.innerHTML = `
                <div class="active-filters-content">
                    <span class="active-filters-label">المرشحات النشطة:</span>
                    <div class="active-filters-badges"></div>
                </div>
            `;
            filterControls.parentNode.insertBefore(activeFilters, filterControls.nextSibling);
        }
    }

    function updateFilterIndicator(dropdownType, text, value) {
        const badgesContainer = document.querySelector('.active-filters-badges');
        if (!badgesContainer) return;

        // Remove existing badge for this filter type
        const existingBadge = badgesContainer.querySelector(`[data-filter="${dropdownType}"]`);
        if (existingBadge) {
            existingBadge.remove();
        }

        // Add new badge if not default value
        if (value !== 'all') {
            const badge = document.createElement('span');
            badge.className = 'filter-badge';
            badge.dataset.filter = dropdownType;
            badge.innerHTML = `
                <span class="filter-badge-text">${text}</span>
                <button class="filter-badge-remove" onclick="clearFilter('${dropdownType}')" aria-label="مسح مرشح ${text}">×</button>
            `;
            badgesContainer.appendChild(badge);
        }

        // Show/hide active filters container
        const activeFilters = document.querySelector('.active-filters');
        if (badgesContainer.children.length > 0) {
            activeFilters.style.display = 'block';
        } else {
            activeFilters.style.display = 'none';
        }
    }

    function clearFilter(filterType) {
        const select = document.getElementById(`${filterType}-filter`);
        if (select) {
            select.value = 'all';
            select.dispatchEvent(new Event('change'));
        }
    }

    function showFilterLoading() {
        const filterControls = document.querySelector('.filter-controls');
        if (filterControls) {
            filterControls.classList.add('loading-filters');

            // Remove loading class after animation
            setTimeout(() => {
                filterControls.classList.remove('loading-filters');
            }, 300);
        }
    }

    // ===== Order Button Functionality =====
    function initOrderButtons() {
        // Add click handlers to all order buttons
        const orderBtns = document.querySelectorAll('.service-order-btn');
        orderBtns.forEach(btn => {
            const onclick = btn.getAttribute('onclick');
            if (onclick) {
                // Remove the onclick attribute to prevent conflicts
                btn.removeAttribute('onclick');

                // Extract service ID and name from onclick string
                const match = onclick.match(/openOrderModal\((\d+),\s*['"]([^'"]+)['"]\)/);
                if (match) {
                    const serviceId = match[1];
                    const serviceName = match[2];
                    btn.addEventListener('click', () => openOrderModal(serviceId, serviceName));
                }
            }
        });
    }

    // Global function to open order modal
    window.openOrderModal = function(serviceId, serviceName) {
        const modal = document.getElementById('order-modal');
        if (!modal) {
            console.error('Order modal not found');
            return;
        }

        // Store the currently focused element for return focus
        modal.dataset.lastFocused = serviceId;

        // Find the service data
        const serviceCard = document.querySelector('[data-service-id="' + serviceId + '"]');
        if (!serviceCard) {
            console.error('Service card not found for ID:', serviceId);
            return;
        }

        // Get service data from the card
        const serviceRate = parseFloat(serviceCard.dataset.serviceRate) || 0;
        const serviceMin = parseInt(serviceCard.dataset.serviceMin) || 0;
        const serviceMax = parseInt(serviceCard.dataset.serviceMax) || 0;
        const serviceDesc = serviceCard.dataset.serviceDesc || '';

        // Populate modal with enhanced information
        const serviceNameEl = document.getElementById('modal-service-name');
        const servicePriceEl = document.getElementById('modal-service-price');
        const serviceRangeEl = document.getElementById('modal-service-range');
        const serviceDescEl = document.getElementById('modal-service-description');

        if (serviceNameEl) serviceNameEl.textContent = serviceName;
        if (servicePriceEl) servicePriceEl.textContent = formatPrice(serviceRate) + ' لكل 1000 وحدة';
        if (serviceRangeEl) serviceRangeEl.textContent = formatNumber(serviceMin) + ' - ' + formatNumber(serviceMax);

        if (serviceDescEl) {
            serviceDescEl.textContent = serviceDesc;
            serviceDescEl.style.display = serviceDesc ? 'block' : 'none';
        }

        // Store service data for price calculation
        modal.dataset.serviceRate = serviceRate;
        modal.dataset.serviceMin = serviceMin;
        modal.dataset.serviceMax = serviceMax;

        // Update quantity inputs with proper constraints
        updateQuantityConstraints(serviceMin, serviceMax);

        // Reset form and calculate initial price
        const orderForm = document.getElementById('order-form');
        if (orderForm) {
            orderForm.reset();
            // Reset order mode to single
            const orderModeInput = document.getElementById('order-mode');
            if (orderModeInput) orderModeInput.value = 'single';

            // Calculate initial price
            setTimeout(() => calculatePrice(), 100);
        }

        // Initialize multiple orders mode
        initMultipleOrdersMode();

        // Show modal with animation
        modal.style.display = 'flex';
        modal.style.opacity = '0';
        modal.style.transform = 'scale(0.9)';

        // Animate in
        requestAnimationFrame(() => {
            modal.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            modal.style.opacity = '1';
            modal.style.transform = 'scale(1)';
        });

        document.body.style.overflow = 'hidden';

        // Focus management for accessibility
        const focusableElements = modal.querySelectorAll(
            'input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled]), button:not([disabled]), [tabindex]:not([tabindex="-1"])'
        );
        modal.dataset.focusableElements = focusableElements.length;

        // Focus on first input or close button
        const firstInput = modal.querySelector('input:not([type="hidden"])');
        const closeButton = modal.querySelector('.modal-close');

        if (firstInput && !firstInput.disabled) {
            setTimeout(() => firstInput.focus(), 300);
        } else if (closeButton) {
            setTimeout(() => closeButton.focus(), 300);
        }

        // Trap focus within modal
        modal.addEventListener('keydown', trapFocus);
    };

    // ===== Modal Functionality =====
    function initModal() {
        const modal = document.getElementById('order-modal');
        const modalClose = document.getElementById('modal-close');
        const cancelBtn = document.getElementById('cancel-order-btn');
        const orderForm = document.getElementById('order-form');

        if (!modal) return;

        // Close modal functions
        function closeModal() {
            modal.style.display = 'none';
            document.body.style.overflow = '';

            // Remove focus trap
            modal.removeEventListener('keydown', trapFocus);

            if (orderForm) orderForm.reset();
            if (document.getElementById('calculated-price')) {
                document.getElementById('calculated-price').textContent = '0.00 LYD';
            }

            // Return focus to the button that opened the modal
            const lastFocused = modal.dataset.lastFocused;
            if (lastFocused) {
                const lastFocusedElement = document.querySelector(`[data-service-id="${lastFocused}"]`);
                if (lastFocusedElement) {
                    lastFocusedElement.focus();
                }
            }
        }

        if (modalClose) modalClose.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

        // Close on backdrop click
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                closeModal();
            }
        });
    }

    // ===== Platform Accordions =====
    function initPlatformAccordions() {
        console.log('Initializing platform accordions...');

        const platformSections = document.querySelectorAll('.platform-section');
        const serviceGroups = document.querySelectorAll('.service-group');

        console.log('Found:', platformSections.length, 'platforms,', serviceGroups.length, 'service groups');

        // Close ALL accordions by default and set proper ARIA states
        setTimeout(() => {
            platformSections.forEach(section => {
                section.classList.add('collapsed');
                const header = section.querySelector('.platform-header');
                if (header) {
                    header.setAttribute('aria-expanded', 'false');
                }
            });
            serviceGroups.forEach(group => {
                group.classList.add('collapsed');
                const header = group.querySelector('.service-group-header');
                if (header) {
                    header.setAttribute('aria-expanded', 'false');
                }
            });

            console.log('All accordions closed by default with proper ARIA states');
        }, 100);

        // Add click and keyboard handlers
        document.querySelectorAll('.platform-header, .service-group-header').forEach(header => {
            header.addEventListener('click', function(e) {
                e.preventDefault();
                toggleAccordion(this);
            });

            header.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    toggleAccordion(this);
                }
            });
        });

        function toggleAccordion(header) {
            const section = header.closest('.platform-section, .service-group');
            if (!section) return;

                const isCollapsed = section.classList.contains('collapsed');
            const isPlatformSection = section.classList.contains('platform-section');

            // Update the clicked section
                section.classList.toggle('collapsed');
            header.setAttribute('aria-expanded', !isCollapsed);

            if (isPlatformSection) {
                // If opening a platform section, open all its service groups
                if (isCollapsed) {
                    const groups = section.querySelectorAll('.service-group');
                    groups.forEach(g => {
                        g.classList.remove('collapsed');
                        const groupHeader = g.querySelector('.service-group-header');
                        if (groupHeader) {
                            groupHeader.setAttribute('aria-expanded', 'true');
                        }
                    });
                } else {
                    // If closing a platform section, close all its service groups
                    const groups = section.querySelectorAll('.service-group');
                    groups.forEach(g => {
                        g.classList.add('collapsed');
                        const groupHeader = g.querySelector('.service-group-header');
                        if (groupHeader) {
                            groupHeader.setAttribute('aria-expanded', 'false');
                        }
                    });
                }
            }
        }
    }

    // ===== Utilities =====
    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }

    function throttle(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    // ===== Scroll Animations =====
    function initScrollAnimations() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-in');
                }
            });
        }, { threshold: 0.1 });

        document.querySelectorAll('.service-card').forEach(card => {
            observer.observe(card);
        });
    }

    // ===== Performance Monitoring =====
    function initPerformanceMonitoring() {
        if (!window.performance || !window.performance.timing) return;

        window.addEventListener('load', function() {
            setTimeout(function() {
                const perfData = window.performance.timing;
                const loadTime = perfData.loadEventEnd - perfData.navigationStart;
                console.log('Page load time:', loadTime + 'ms');
            }, 100);
        });
    }

    // ===== Enhanced Dropdown Utilities =====

    // Initialize custom dropdown functionality - FINAL WORKING VERSION
    function initCustomDropdowns() {
        const dropdowns = document.querySelectorAll('.custom-dropdown');

        dropdowns.forEach(dropdown => {
            const trigger = dropdown.querySelector('.dropdown-trigger');
            const menu = dropdown.querySelector('.dropdown-menu');
            const options = dropdown.querySelectorAll('.dropdown-option');
            const dropdownType = dropdown.dataset.dropdown;

            if (trigger && menu && options.length > 0) {
                let currentIndex = 0;

                // Make options focusable
                options.forEach((option, index) => {
                    option.setAttribute('tabindex', '0');
                    
                    if (option.getAttribute('aria-selected') === 'true') {
                        currentIndex = index;
                        trigger.querySelector('.dropdown-text').textContent = option.textContent;
                    }
                });

                // Toggle dropdown on trigger click
                trigger.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const isOpen = menu.classList.contains('open');
                    
                    // Close all other dropdowns
                    closeAllDropdowns();
                    
                    if (!isOpen) {
                        openDropdown(trigger, menu);
                    }
                });

                // Keyboard support for trigger
                trigger.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ' || e.key === 'ArrowDown') {
                        e.preventDefault();
                        e.stopPropagation();
                        
                        if (!menu.classList.contains('open')) {
                            openDropdown(trigger, menu);
                            if (options[currentIndex]) {
                                setTimeout(() => options[currentIndex].focus(), 50);
                            }
                        }
                    } else if (e.key === 'Escape') {
                        closeDropdown(trigger, menu);
                    }
                });

                // Option handlers
                options.forEach((option, index) => {
                    // Click handler
                    option.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        selectOption(trigger, menu, option, dropdownType);
                        currentIndex = index;
                    });

                    // Keyboard navigation
                    option.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            selectOption(trigger, menu, option, dropdownType);
                            currentIndex = index;
                        } else if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            const nextIndex = (index + 1) % options.length;
                            if (options[nextIndex]) {
                                options[nextIndex].focus();
                            }
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            const prevIndex = index === 0 ? options.length - 1 : index - 1;
                            if (options[prevIndex]) {
                                options[prevIndex].focus();
                            }
                        } else if (e.key === 'Escape') {
                            e.preventDefault();
                            closeDropdown(trigger, menu);
                            trigger.focus();
                        } else if (e.key === 'Home') {
                            e.preventDefault();
                            if (options[0]) {
                                options[0].focus();
                            }
                        } else if (e.key === 'End') {
                            e.preventDefault();
                            if (options[options.length - 1]) {
                                options[options.length - 1].focus();
                            }
                        }
                    });
                });
            }
        });

        // Global click handler to close dropdowns
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.custom-dropdown')) {
                closeAllDropdowns();
            }
        });
    }

    function openDropdown(trigger, menu) {
        trigger.setAttribute('aria-expanded', 'true');
        menu.classList.add('open');
    }

    function closeDropdown(trigger, menu) {
        trigger.setAttribute('aria-expanded', 'false');
        menu.classList.remove('open');
    }

    function closeAllDropdowns() {
        const allMenus = document.querySelectorAll('.dropdown-menu.open');
        allMenus.forEach(menu => {
            const trigger = menu.previousElementSibling;
            if (trigger && trigger.classList.contains('dropdown-trigger')) {
                closeDropdown(trigger, menu);
            }
        });
    }

    function selectOption(trigger, menu, option, dropdownType) {
        const value = option.getAttribute('data-value');
        const text = option.textContent;

        // Update selection state
        const allOptions = menu.querySelectorAll('.dropdown-option');
        allOptions.forEach(opt => {
            opt.setAttribute('aria-selected', 'false');
        });
        option.setAttribute('aria-selected', 'true');

        // Update trigger text
        trigger.querySelector('.dropdown-text').textContent = text;

        // Close dropdown
        closeDropdown(trigger, menu);
        trigger.focus();

        // Dispatch custom event
        const event = new CustomEvent('dropdownChanged', {
            detail: { value: value, text: text, dropdownType: dropdownType }
        });
        trigger.dispatchEvent(event);
        document.dispatchEvent(event);
    }

    // ===== Accessibility Utilities =====

    // Focus trap for modal
    function trapFocus(e) {
        if (e.key !== 'Tab') return;

        const modal = document.getElementById('order-modal');
        const focusableElements = modal.querySelectorAll(
            'input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled]), button:not([disabled]), [tabindex]:not([tabindex="-1"])'
        );

        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];

        if (e.shiftKey) {
            if (document.activeElement === firstElement) {
                e.preventDefault();
                lastElement.focus();
            }
        } else {
            if (document.activeElement === lastElement) {
                e.preventDefault();
                firstElement.focus();
            }
        }
    }

    // Keyboard navigation is now handled within initEnhancedDropdowns() for better integration

    // ===== Performance Utilities =====

    // Debounce function for performance optimization
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Throttle function for scroll events
    function throttle(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    // Intersection Observer for performance
    function initIntersectionObserver() {
        if (!window.IntersectionObserver) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-in');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '50px'
        });

        // Observe service cards for staggered animations
        document.querySelectorAll('.service-card').forEach((card, index) => {
            card.style.setProperty('--animation-delay', `${index * 0.1}s`);
            observer.observe(card);
        });
    }

    // ===== Code Quality Improvements =====

    // Utility function for consistent number formatting
    function formatNumber(num) {
        return parseInt(num).toLocaleString('ar-LY');
    }

    // Utility function for consistent price formatting
    function formatPrice(price) {
        return parseFloat(price).toFixed(2);
    }

    // Centralized animation class management
    function addAnimationClass(element, animationClass, delay = 0) {
        element.style.animationDelay = `${delay}s`;
        element.classList.add(animationClass);

        // Clean up after animation
        setTimeout(() => {
            element.classList.remove(animationClass);
        }, 1000);
    }

    // Enhanced error handling with user feedback
    function handleError(error, context = '') {
        console.error(`Catalog Error [${context}]:`, error);

        // Show user-friendly error message
        const errorMessage = document.createElement('div');
        errorMessage.className = 'error-toast';
        errorMessage.innerHTML = `
            <div class="error-toast-content">
                <span class="error-toast-icon">⚠️</span>
                <span class="error-toast-message">حدث خطأ. يرجى المحاولة مرة أخرى.</span>
                <button class="error-toast-close" onclick="this.parentElement.parentElement.remove()">×</button>
            </div>
        `;

        document.body.appendChild(errorMessage);

        // Auto-remove after 5 seconds
        setTimeout(() => {
            if (errorMessage.parentNode) {
                errorMessage.remove();
            }
        }, 5000);
    }

    // ===== Initialization Enhancements =====

    // Enhanced initialization with error handling
    function init() {
        try {
            initSearch();
            initFilters();
            initModal();
            initOrderButtons();
            initPlatformAccordions();
            initScrollAnimations();
            initPerformanceMonitoring();

            // New enhanced features
            initCustomDropdowns();
            initIntersectionObserver();

            console.log('✅ Catalog page initialized successfully');
        } catch (error) {
            handleError(error, 'initialization');
        }
    }

    // DOM ready check with fallback
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Enhanced keyboard navigation for service cards
    function initServiceCardNavigation() {
        const serviceCards = document.querySelectorAll('.service-card');
        serviceCards.forEach((card, index) => {
            card.setAttribute('tabindex', '0');
            card.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    const orderBtn = card.querySelector('.service-order-btn');
                    if (orderBtn) {
                        orderBtn.click();
                    }
                }
            });
        });
    }

    // Initialize enhanced accessibility features
    document.addEventListener('DOMContentLoaded', function() {
        initServiceCardNavigation();
    });

})();