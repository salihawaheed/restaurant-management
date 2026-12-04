/* ==========================================================================
   LUXURY MULTI-CUISINE RESTAURANT MANAGEMENT SYSTEM - SHARED JAVASCRIPT
   ========================================================================== */

(function () {
    'use strict';

    const CART_STORAGE_KEY = 'veranda_emerald_cart_v1';

    function formatPKR(amount) {
        const num = Number(amount) || 0;
        return 'PKR ' + num.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function showToast(message) {
        let toast = document.getElementById('globalToastBanner');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'globalToastBanner';
            toast.className = 'toast-banner';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('show');

        clearTimeout(window.__toastTimer);
        window.__toastTimer = setTimeout(() => {
            toast.classList.remove('show');
        }, 2800);
    }

    function getCart() {
        try {
            const raw = localStorage.getItem(CART_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (err) {
            return [];
        }
    }

    function saveCart(cartItems) {
        try {
            localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cartItems));
        } catch (err) {
            // Ignore storage quota errors
        }
        updateCartBadge(cartItems);
        syncCartWithServer(cartItems);
    }

    function updateCartBadge(cartItems) {
        const items = cartItems || getCart();
        const totalQty = items.reduce((sum, item) => sum + (parseInt(item.quantity, 10) || 0), 0);
        document.querySelectorAll('[data-cart-count]').forEach((el) => {
            el.textContent = String(totalQty);
        });
    }

    function syncCartWithServer(cartItems) {
        const endpoint = window.APP_CART_SYNC_URL || 'order.php?action=sync_cart';
        fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ items: cartItems })
        }).catch(() => {
            // Fallback works seamlessly via localStorage and form submission
        });
    }

    function addItemToCart(item) {
        const cart = getCart();
        const existingIndex = cart.findIndex((entry) => Number(entry.id) === Number(item.id));
        if (existingIndex > -1) {
            cart[existingIndex].quantity = (parseInt(cart[existingIndex].quantity, 10) || 1) + 1;
        } else {
            cart.push({
                id: Number(item.id),
                name: String(item.name),
                price: Number(item.price),
                image: String(item.image || ''),
                category: String(item.category || ''),
                quantity: 1
            });
        }
        saveCart(cart);
        showToast(item.name + ' added to your order cart.');
    }

    function updateItemQuantity(itemId, newQty) {
        let cart = getCart();
        const qty = parseInt(newQty, 10);
        if (Number.isNaN(qty) || qty <= 0) {
            cart = cart.filter((entry) => Number(entry.id) !== Number(itemId));
        } else {
            cart = cart.map((entry) => {
                if (Number(entry.id) === Number(itemId)) {
                    return Object.assign({}, entry, { quantity: qty });
                }
                return entry;
            });
        }
        saveCart(cart);
        return cart;
    }

    function removeItemFromCart(itemId) {
        const cart = getCart().filter((entry) => Number(entry.id) !== Number(itemId));
        saveCart(cart);
        return cart;
    }

    // Mobile Navigation Toggle
    function initMobileNav() {
        const toggleBtn = document.getElementById('mobileMenuToggle');
        const navLinks = document.getElementById('mainNavLinks');
        if (!toggleBtn || !navLinks) return;

        toggleBtn.addEventListener('click', function () {
            const isOpen = navLinks.classList.toggle('open');
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            toggleBtn.textContent = isOpen ? '✕' : '☰';
        });

        navLinks.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => {
                navLinks.classList.remove('open');
                toggleBtn.setAttribute('aria-expanded', 'false');
                toggleBtn.textContent = '☰';
            });
        });
    }

    // Add-to-Cart Buttons across pages
    function initAddToCartButtons() {
        document.addEventListener('click', function (event) {
            const btn = event.target.closest('.js-add-to-cart');
            if (!btn) return;

            event.preventDefault();
            const item = {
                id: btn.getAttribute('data-id'),
                name: btn.getAttribute('data-name'),
                price: btn.getAttribute('data-price'),
                image: btn.getAttribute('data-image') || '',
                category: btn.getAttribute('data-category') || ''
            };

            if (!item.id || !item.name) return;
            addItemToCart(item);
        });
    }

    // Menu Live Search & Category Filtering
    function initMenuFiltering() {
        const searchInput = document.getElementById('menuSearchInput');
        const filterButtons = document.querySelectorAll('.js-category-filter');
        const categorySections = document.querySelectorAll('.menu-category-section');
        const menuCards = document.querySelectorAll('.js-menu-card');
        const noResultsBox = document.getElementById('menuNoResults');

        if (!menuCards.length) return;

        let activeCategory = window.INITIAL_MENU_CATEGORY || 'all';

        function applyFilters() {
            const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            let visibleCount = 0;

            menuCards.forEach((card) => {
                const cardCategory = card.getAttribute('data-category-slug') || '';
                const cardName = (card.getAttribute('data-name') || '').toLowerCase();
                const cardDesc = (card.getAttribute('data-desc') || '').toLowerCase();

                const matchesCategory = (activeCategory === 'all') || (cardCategory === activeCategory);
                const matchesQuery = !query || cardName.includes(query) || cardDesc.includes(query);

                if (matchesCategory && matchesQuery) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            categorySections.forEach((section) => {
                const visibleInSection = section.querySelectorAll('.js-menu-card:not([style*="display: none"])').length;
                section.style.display = visibleInSection > 0 ? '' : 'none';
            });

            if (noResultsBox) {
                noResultsBox.style.display = visibleCount === 0 ? 'block' : 'none';
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        filterButtons.forEach((btn) => {
            btn.addEventListener('click', function () {
                activeCategory = this.getAttribute('data-category') || 'all';
                filterButtons.forEach((b) => b.classList.remove('active'));
                this.classList.add('active');
                applyFilters();
            });
        });

        applyFilters();
    }

    // Scroll Reveal Observer
    function initScrollReveal() {
        const elements = document.querySelectorAll('.reveal-on-scroll');
        if (!elements.length) return;

        if (!('IntersectionObserver' in window)) {
            elements.forEach((el) => el.classList.add('is-visible'));
            return;
        }

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        elements.forEach((el) => observer.observe(el));
    }

    // Basic Client-Side Form Validation Enhancements
    function initFormValidation() {
        document.querySelectorAll('form[data-validate="true"]').forEach((form) => {
            form.addEventListener('submit', function (event) {
                const requiredFields = form.querySelectorAll('[required]');
                let firstInvalid = null;

                requiredFields.forEach((field) => {
                    const val = (field.value || '').trim();
                    if (!val) {
                        field.style.borderColor = '#B8654B';
                        if (!firstInvalid) firstInvalid = field;
                    } else {
                        field.style.borderColor = '';
                    }
                });

                if (firstInvalid) {
                    event.preventDefault();
                    firstInvalid.focus();
                    showToast('Please complete all required fields marked with *.');
                }
            });
        });
    }

    // Expose cart helpers globally for order.php
    window.RestaurantCart = {
        get: getCart,
        save: saveCart,
        add: addItemToCart,
        updateQty: updateItemQuantity,
        remove: removeItemFromCart,
        formatPKR: formatPKR,
        showToast: showToast
    };

    document.addEventListener('DOMContentLoaded', function () {
        updateCartBadge();
        initMobileNav();
        initAddToCartButtons();
        initMenuFiltering();
        initScrollReveal();
        initFormValidation();
    });
})();