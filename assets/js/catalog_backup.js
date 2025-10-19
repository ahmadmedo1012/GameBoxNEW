/**
 * Catalog Page - Optimized JavaScript
 * Fast, smooth, professional interactions
 */

(function() {
    'use strict';
    
    // Debounce utility
    function debounce(func, wait) {
        let timeout;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(this, args), wait);
        };
    }
    
    // Throttle utility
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
    
    // Initialize on DOM ready
    document.addEventListener('DOMContentLoaded', init);

    function init() {
        initSearch();
        initFilters();
        initQuickFilters();
        initModal();
        initLazyLoading();
        initPlatformAccordions();
        initScrollAnimations();
        initPerformanceMonitoring();
        initOrderButtons();
    }

    // ===== Order Button Functionality =====
    function initOrderButtons() {
        // Add click handlers to all order buttons
        const orderBtns = document.querySelectorAll('[onclick*="openOrderModal"]');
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

        // Find the service data
        const serviceCard = document.querySelector(`[data-service-id="${serviceId}"]`);
        if (!serviceCard) {
            console.error('Service card not found for ID:', serviceId);
            return;
        }

        // Get service data from the card
        const serviceRate = serviceCard.dataset.serviceRate || 0;
        const serviceMin = serviceCard.dataset.serviceMin || 0;
        const serviceMax = serviceCard.dataset.serviceMax || 0;
        const serviceDesc = serviceCard.dataset.serviceDesc || '';

        // Populate modal
        document.getElementById('modal-service-name').textContent = serviceName;
        document.getElementById('modal-service-price').textContent = serviceRate.toFixed(2) + ' LYD/1k';
        document.getElementById('modal-service-range').textContent = `${serviceMin} - ${serviceMax}`;

        if (serviceDesc) {
            document.getElementById('modal-service-description').textContent = serviceDesc;
            document.getElementById('modal-service-description').style.display = 'block';
        }

        // Store service data for price calculation
        modal.dataset.serviceRate = serviceRate;
        modal.dataset.serviceMin = serviceMin;
        modal.dataset.serviceMax = serviceMax;

        // Reset form
        const orderForm = document.getElementById('order-form');
        if (orderForm) {
            orderForm.reset();
            // Reset order mode to single
            const orderModeInput = document.getElementById('order-mode');
            if (orderModeInput) orderModeInput.value = 'single';
        }

        // Show modal
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';

        // Focus on first input
        const firstInput = modal.querySelector('input:not([type="hidden"])');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 100);
        }
    };
    
    // ===== Performance Monitoring =====
    function initPerformanceMonitoring() {
        if (!window.performance || !window.performance.timing) return;
        
        window.addEventListener('load', function() {
            setTimeout(function() {
                const perfData = window.performance.timing;
                const pageLoadTime = perfData.loadEventEnd - perfData.navigationStart;
                const connectTime = perfData.responseEnd - perfData.requestStart;
                const renderTime = perfData.domComplete - perfData.domLoading;
                
                // Log to console in dev mode
                if (window.location.search.includes('debug=1')) {
                    console.log('📊 Performance Metrics:', {
                        'Page Load': Math.round(pageLoadTime) + 'ms',
                        'Server Response': Math.round(connectTime) + 'ms',
                        'DOM Render': Math.round(renderTime) + 'ms'
                    });
                }
                
                // Send to analytics if available
                if (window.gtag) {
                    gtag('event', 'timing_complete', {
                        'name': 'catalog_load',
                        'value': pageLoadTime,
                        'event_category': 'Performance'
                    });
                }
            }, 0);
        });
    }
    
    // ===== Search Functionality =====
    function initSearch() {
        const searchInput = document.getElementById('search-input');
        const searchClear = document.getElementById('search-clear');
        
        if (!searchInput) return;
        
        // Show/hide clear button
        searchInput.addEventListener('input', function() {
            searchClear.style.display = this.value ? 'block' : 'none';
        });
        
        // Clear search
        if (searchClear) {
            searchClear.addEventListener('click', function() {
                searchInput.value = '';
                searchClear.style.display = 'none';
                searchInput.focus();
                updateFilters();
            });
        }
        
        // Debounced search
        const debouncedSearch = debounce(function() {
            updateFilters();
        }, 500);
        
        searchInput.addEventListener('input', debouncedSearch);
    }
    
    // ===== Filter Dropdowns =====
    function initFilters() {
        const platformFilter = document.getElementById('platform-filter');
        const typeFilter = document.getElementById('type-filter');
        const sortFilter = document.getElementById('sort-filter');
        const resetBtn = document.getElementById('reset-filters-btn');
        
        [platformFilter, typeFilter, sortFilter].forEach(filter => {
            if (filter) {
                filter.addEventListener('change', updateFilters);
            }
        });
        
        // Reset filters button
        if (resetBtn) {
            resetBtn.addEventListener('click', resetAllFilters);
        }
        
        // Individual filter remove buttons
        const removeFilterBtns = document.querySelectorAll('.remove-filter');
        removeFilterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                removeFilter(this.dataset.filter);
            });
        });
    }
    
    // ===== Reset All Filters =====
    function resetAllFilters() {
        const searchInput = document.getElementById('search-input');
        const platformFilter = document.getElementById('platform-filter');
        const typeFilter = document.getElementById('type-filter');
        const sortFilter = document.getElementById('sort-filter');
        
        if (searchInput) searchInput.value = '';
        if (platformFilter) platformFilter.value = 'all';
        if (typeFilter) typeFilter.value = 'all';
        if (sortFilter) sortFilter.value = 'popular';
        
        // Update URL and apply filters
        window.history.replaceState({}, '', window.location.pathname);
        
        // Reset quick filter chips
        const chips = document.querySelectorAll('.quick-filter-chip');
        chips.forEach(c => c.classList.remove('active'));
        const allChip = document.querySelector('.quick-filter-chip[data-platform="all"]');
        if (allChip) allChip.classList.add('active');
        
        // Apply filtering
        filterServicesInstantly('', 'all', 'all', 'popular');
        
        // Show success message
        showToast('✅ تم إعادة تعيين جميع الفلاتر', 'success');
    }
    
    // ===== Remove Individual Filter =====
    function removeFilter(filterType) {
        const searchInput = document.getElementById('search-input');
        const platformFilter = document.getElementById('platform-filter');
        const typeFilter = document.getElementById('type-filter');
        
        switch(filterType) {
            case 'search':
                if (searchInput) searchInput.value = '';
                break;
            case 'platform':
                if (platformFilter) platformFilter.value = 'all';
                // Reset quick filter chips
                const chips = document.querySelectorAll('.quick-filter-chip');
                chips.forEach(c => c.classList.remove('active'));
                const allChip = document.querySelector('.quick-filter-chip[data-platform="all"]');
                if (allChip) allChip.classList.add('active');
                break;
            case 'type':
                if (typeFilter) typeFilter.value = 'all';
                break;
        }
        
        updateFilters();
    }
    
    // ===== Toast Notification =====
    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            padding: 1rem 1.5rem;
            background: ${type === 'success' ? '#10b981' : '#3b82f6'};
            color: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10000;
            animation: slideIn 0.3s ease;
            font-weight: 600;
        `;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 2000);
    }
    
    // ===== Quick Filter Chips =====
    function initQuickFilters() {
        const chips = document.querySelectorAll('.quick-filter-chip');
        const platformFilter = document.getElementById('platform-filter');
        
        chips.forEach(chip => {
            chip.addEventListener('click', function() {
                const platform = this.dataset.platform;
                
                // Update platform filter
                if (platformFilter) {
                    platformFilter.value = platform;
                }
                
                // Update active state
                chips.forEach(c => c.classList.remove('active'));
                this.classList.add('active');
                
                // Apply filter
                updateFilters();
            });
        });
    }
    
    // ===== Update Filters =====
    function updateFilters() {
        const searchInput = document.getElementById('search-input');
        const platformFilter = document.getElementById('platform-filter');
        const typeFilter = document.getElementById('type-filter');
        const sortFilter = document.getElementById('sort-filter');
        
        const params = new URLSearchParams();
        
        const search = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const platform = platformFilter ? platformFilter.value : 'all';
        const type = typeFilter ? typeFilter.value : 'all';
        const sort = sortFilter ? sortFilter.value : 'popular';
        
        // Update URL parameters
        if (search) params.set('q', search);
        if (platform !== 'all') params.set('platform', platform);
        if (type !== 'all') params.set('type', type);
        if (sort !== 'popular') params.set('sort', sort);
        
        // ⚡ INSTANT FILTERING - No page reload!
        const newUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
        window.history.replaceState({}, '', newUrl);
        
        // Apply instant filtering
        filterServicesInstantly(search, platform, type, sort);
    }
    
    // ===== Instant Filter Function (Enhanced for Arabic) =====
    function filterServicesInstantly(search, platform, type, sort) {
        const allPlatforms = document.querySelectorAll('.platform-section');
        let visibleCount = 0;
        
        // Show loading indicator
        const loadingIndicator = document.querySelector('.loading-indicator');
        if (loadingIndicator) {
            loadingIndicator.style.display = 'block';
        }
        
        // Use requestAnimationFrame for smooth filtering
        requestAnimationFrame(() => {
            allPlatforms.forEach(platformSection => {
                // Get platform ID from data attribute (more reliable)
                const platformId = platformSection.querySelector('.platform-header')?.dataset.platform || '';
                const platformTitle = platformSection.querySelector('.platform-title');
                if (!platformTitle) return;
                
                // Get platform name (already in Arabic)
                const platformName = platformTitle.textContent.trim()
                    .replace(/[📷👥🐦🎵📺👻✈️💬💼🌐📌✖️🔴]\s*/, '')
                    .toLowerCase();
                
                const serviceGroups = platformSection.querySelectorAll('.service-group');
                let platformVisible = false;
                
                serviceGroups.forEach(group => {
                    // Get type from badge (already in Arabic)
                    const typeBadge = group.querySelector('.service-type-badge');
                    const groupType = typeBadge ? typeBadge.textContent.trim().toLowerCase() : '';
                    
                    const cards = group.querySelectorAll('.service-card');
                    let groupVisible = false;
                    
                    cards.forEach(card => {
                        const title = card.querySelector('.service-card__title')?.textContent.toLowerCase() || '';
                        const desc = card.querySelector('.service-card__desc')?.textContent.toLowerCase() || '';
                        const serviceName = card.dataset.serviceName?.toLowerCase() || '';
                        
                        // Enhanced filter logic with Arabic support
                        const matchesSearch = !search || 
                            title.includes(search) || 
                            desc.includes(search) || 
                            serviceName.includes(search) ||
                            platformName.includes(search) ||
                            groupType.includes(search);
                        
                        const matchesPlatform = platform === 'all' || 
                            platformId.includes(platform) ||
                            platformName.includes(platform.toLowerCase());
                        
                        const matchesType = type === 'all' || 
                            groupType.includes(type.toLowerCase());
                    
                    if (matchesSearch && matchesPlatform && matchesType) {
                        card.style.display = 'block';
                        groupVisible = true;
                        platformVisible = true;
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                });
                
                // Show/hide group
                group.style.display = groupVisible ? 'block' : 'none';
            });
            
            // Show/hide platform section AND open it if visible
            if (platformVisible) {
                platformSection.style.display = 'block';
                // Auto-open visible sections
                platformSection.classList.remove('collapsed');
            } else {
                platformSection.style.display = 'none';
            }
        });
        
        // Update results count
        updateResultsCount(visibleCount);
        
        // Show/hide empty state
        const servicesGrid = document.querySelector('.services-grid');
        const emptyState = document.querySelector('.empty-state');
        
        if (visibleCount === 0) {
            if (servicesGrid) servicesGrid.style.display = 'none';
            if (emptyState) {
                emptyState.style.display = 'block';
                const emptyText = emptyState.querySelector('.empty-state__text');
                if (emptyText && search) {
                    emptyText.textContent = `لم نجد خدمات تطابق بحثك "${search}". جرب كلمات مختلفة.`;
                }
            }
        } else {
            if (servicesGrid) servicesGrid.style.display = 'flex';
            if (emptyState) emptyState.style.display = 'none';
        }
        
        // Hide loading indicator
        if (loadingIndicator) {
            loadingIndicator.style.display = 'none';
        }
        
        // Smooth scroll to results
        if (visibleCount > 0 && (search || platform !== 'all' || type !== 'all')) {
            const firstVisibleCard = document.querySelector('.service-card[style*="display: block"]');
            if (firstVisibleCard) {
                firstVisibleCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
        });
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
    
    // ===== Modal Functionality =====
    function initModal() {
        const modal = document.getElementById('order-modal');
        const modalClose = document.getElementById('modal-close');
        const cancelBtn = document.getElementById('cancel-order-btn');
        const orderForm = document.getElementById('order-form');
        const orderBtns = document.querySelectorAll('.service-order-btn');
        
        if (!modal) return;
        
        // Open modal
        orderBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                
                const serviceId = this.dataset.serviceId;
                const serviceName = this.dataset.serviceName;
                const serviceRate = parseFloat(this.dataset.serviceRate);
                const serviceMin = this.dataset.serviceMin;
                const serviceMax = this.dataset.serviceMax;
                const externalId = this.dataset.externalId || '';
                
                // Populate modal
                document.getElementById('modal-service-name').textContent = serviceName;
                document.getElementById('modal-service-price').textContent = serviceRate.toFixed(2) + ' LYD/1k';
                document.getElementById('modal-service-range').textContent = `${serviceMin} - ${serviceMax}`;
                
                if (document.getElementById('order-service-id')) {
                    document.getElementById('order-service-id').value = serviceId;
                }
                // create or set external id hidden field
                let extField = document.getElementById('order-external-service-id');
                if (!extField) {
                    extField = document.createElement('input');
                    extField.type = 'hidden';
                    extField.name = 'external_service_id';
                    extField.id = 'order-external-service-id';
                    if (document.getElementById('order-form')) {
                        document.getElementById('order-form').appendChild(extField);
                    }
                }
                extField.value = externalId;
                
                const quantityInput = document.getElementById('order-quantity');
                if (quantityInput) {
                    quantityInput.min = serviceMin;
                    quantityInput.max = serviceMax;
                    quantityInput.value = serviceMin;
                    
                    document.getElementById('min-quantity').textContent = serviceMin;
                    document.getElementById('max-quantity').textContent = serviceMax;
                }
                
                // Store rate for price calculation
                modal.dataset.serviceRate = serviceRate;
                
                // Show modal
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
                
                // Calculate initial price
                if (quantityInput) {
                    calculatePrice(serviceMin, serviceRate);
                }
            });
        });
        
        // Close modal
        function closeModal() {
            modal.style.display = 'none';
            document.body.style.overflow = '';
            if (orderForm) orderForm.reset();
            if (document.getElementById('calculated-price')) {
                document.getElementById('calculated-price').textContent = '0.00 LYD';
            }
        }
        
        if (modalClose) modalClose.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
        
        // Click overlay to close
        modal.addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        
        // Price calculation
        const quantityInput = document.getElementById('order-quantity');
        if (quantityInput) {
            quantityInput.addEventListener('input', function() {
                const quantity = parseInt(this.value) || 0;
                const rate = parseFloat(modal.dataset.serviceRate) || 0;
                calculatePrice(quantity, rate);
            });
        }
        
        // Form submission
        if (orderForm) {
            orderForm.addEventListener('submit', handleOrderSubmit);
        }
    }
    
    function calculatePrice(quantity, rate) {
        const price = (quantity / 1000) * rate;
        const priceElement = document.getElementById('calculated-price');
        if (priceElement) {
            priceElement.textContent = price.toFixed(2) + ' LYD';
        }
    }
    
    function handleOrderSubmit(e) {
        e.preventDefault();
        
        const submitBtn = document.getElementById('submit-order-btn');
        const serviceId = document.getElementById('order-service-id').value;
        const target = document.getElementById('order-target').value;
        const quantity = document.getElementById('order-quantity').value;
        
        // Validation
        if (!serviceId || !target || !quantity) {
            showAlert('❌ يرجى ملء جميع الحقول', 'error');
            return;
        }
        
        // Disable button
        submitBtn.disabled = true;
        submitBtn.textContent = 'جارٍ المعالجة...';
        
        const formData = new FormData(this);
        
        // Send request
        const xhr = new XMLHttpRequest();
        xhr.open('POST', '/order.php', true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        
        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    
                    if (data && data.success) {
                        showAlert('✅ تم إنشاء الطلب بنجاح!', 'success');
                        
                        // Redirect to orders page after 800ms
                        setTimeout(() => {
                            window.location.href = '/account/orders.php';
                        }, 800);
                    } else {
                        const errorMsg = (data && data.message) ? data.message : 'حدث خطأ غير متوقع';
                        showAlert('❌ ' + errorMsg, 'error');
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'تأكيد الطلب';
                    }
                } catch (e) {
                    console.error('JSON parse error:', e);
                    showAlert('❌ خطأ في الاستجابة من الخادم', 'error');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'تأكيد الطلب';
                }
            } else {
                showAlert('❌ خطأ في الخادم (رمز ' + xhr.status + ')', 'error');
                submitBtn.disabled = false;
                submitBtn.textContent = 'تأكيد الطلب';
            }
        };
        
        xhr.onerror = function() {
            showAlert('❌ خطأ في الاتصال بالخادم', 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = 'تأكيد الطلب';
        };
        
        xhr.timeout = 30000;
        xhr.ontimeout = function() {
            showAlert('❌ انتهت مهلة الاتصال', 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = 'تأكيد الطلب';
        };
        
        xhr.send(formData);
    }
    
    // ===== Alert/Toast =====
    function showAlert(message, type) {
        // Remove existing alerts
        const existing = document.querySelectorAll('.toast-alert');
        existing.forEach(el => el.remove());
        
        const alert = document.createElement('div');
        alert.className = 'toast-alert toast-' + type;
        alert.textContent = message;
        alert.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? '#28a745' : '#dc3545'};
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            z-index: 100000;
            font-weight: 600;
            animation: slideInRight 0.3s ease, slideOutRight 0.3s ease 2.7s;
        `;
        
        document.body.appendChild(alert);
        
        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 3000);
    }
    
    // ===== Lazy Loading =====
    function initLazyLoading() {
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                            // Preload image before setting src
                            const tempImg = new Image();
                            tempImg.onload = function() {
                                img.src = img.dataset.src;
                                img.classList.add('loaded');
                                observer.unobserve(img);
                            };
                            tempImg.onerror = function() {
                                console.warn('Failed to load image:', img.dataset.src);
                                img.classList.add('error');
                                observer.unobserve(img);
                            };
                            tempImg.src = img.dataset.src;
                        }
                    }
                });
            }, {
                rootMargin: '100px', // Increased for better UX
                threshold: 0.01
            });
            
            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        } else {
            // Fallback for browsers without IntersectionObserver
            document.querySelectorAll('img[data-src]').forEach(img => {
                img.src = img.dataset.src;
                img.classList.add('loaded');
            });
        }
    }
    
    // ===== Scroll Animations =====
    function initScrollAnimations() {
        if ('IntersectionObserver' in window) {
            const animObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            }, {
                threshold: 0.1
            });
            
            document.querySelectorAll('[data-aos]').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                el.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                animObserver.observe(el);
            });
        }
    }
    
    // Add CSS animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
    
    // ===== Platform Accordions =====
    function initPlatformAccordions() {
        console.log('Initializing platform accordions...');
        
        const accordionHeaders = document.querySelectorAll('.accordion-header');
        const platformSections = document.querySelectorAll('.platform-section');
        const serviceGroups = document.querySelectorAll('.service-group');
        
        console.log('Found:', platformSections.length, 'platforms,', serviceGroups.length, 'service groups');
        
        // Small delay to ensure DOM is ready
        setTimeout(() => {
            // Close ALL accordions by default - both platforms and service groups
            platformSections.forEach(section => {
                section.classList.add('collapsed');
            });
            serviceGroups.forEach(group => {
                group.classList.add('collapsed');
            });
            
            console.log('All accordions closed by default');
        }, 100);
        
        // Add click handlers
        accordionHeaders.forEach(header => {
            header.addEventListener('click', function(e) {
                e.preventDefault();
                const section = this.closest('.platform-section, .service-group');
                const isCollapsed = section.classList.contains('collapsed');

                // Toggle the clicked section
                section.classList.toggle('collapsed');

                // If opening a platform section, open all its service groups
                if (isCollapsed && section.classList.contains('platform-section')) {
                    const groups = section.querySelectorAll('.service-group');
                    groups.forEach(g => g.classList.remove('collapsed'));
                }
            });
        });
    }

})();

