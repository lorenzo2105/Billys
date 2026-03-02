/**
 * Billy's Fast Food - Main Application JavaScript
 * Vanilla JS ES6+ - Cart, Navigation, AJAX, UI
 */

'use strict';

const App = {
    baseUrl: '',
    csrfToken: '',

    init() {
        this.baseUrl = window.APP?.baseUrl || '';
        this.csrfToken = window.APP?.csrfToken || '';

        this.initNavigation();
        this.initUserMenu();
        this.initCategoryTabs();
        this.initAddToCart();
        this.initProductDetail();
        this.initCartPage();
        this.updateCartBadge();
        this.initFlashAutoHide();
    },

    // ── Navigation ───────────────────────────────────────────
    initNavigation() {
        const hamburger = document.getElementById('hamburgerBtn');
        const nav = document.getElementById('mainNav');
        if (hamburger && nav) {
            hamburger.addEventListener('click', () => {
                nav.classList.toggle('open');
            });
        }
    },

    initUserMenu() {
        const btn = document.getElementById('userMenuBtn');
        const dropdown = document.getElementById('userDropdown');
        if (btn && dropdown) {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                dropdown.classList.toggle('show');
            });
            document.addEventListener('click', () => {
                dropdown.classList.remove('show');
            });
        }
    },

    initFlashAutoHide() {
        const alert = document.getElementById('flashAlert');
        if (alert) {
            setTimeout(() => {
                alert.style.transition = 'opacity .3s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 4000);
        }
    },

    // ── Category Tabs ────────────────────────────────────────
    initCategoryTabs() {
        const tabs = document.querySelectorAll('.category-tab');
        const categories = document.querySelectorAll('.menu-category');

        if (!tabs.length || !categories.length) return;

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const slug = tab.dataset.category;

                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                categories.forEach(cat => {
                    if (slug === 'all' || cat.dataset.categorySlug === slug) {
                        cat.style.display = '';
                    } else {
                        cat.style.display = 'none';
                    }
                });
            });
        });
    },

    // ── Add to Cart (Menu page) ──────────────────────────────
    initAddToCart() {
        document.querySelectorAll('.btn-add-to-cart').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const productId = btn.dataset.productId;
                const restaurantId = btn.dataset.restaurantId || document.getElementById('currentRestaurantId')?.value;

                if (!restaurantId) {
                    this.showToast('Veuillez sélectionner un restaurant.', 'error');
                    return;
                }

                this.addToCart(productId, 1, restaurantId, []);
            });
        });

        // Quick add from home page (featured products)
        document.querySelectorAll('.add-to-cart-quick').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const productId = btn.dataset.productId;
                // Use first restaurant as default for quick add
                this.addToCart(productId, 1, 1, []);
            });
        });
    },

    // ── Product Detail Page ──────────────────────────────────
    initProductDetail() {
        const qtyMinus = document.getElementById('qtyMinus');
        const qtyPlus = document.getElementById('qtyPlus');
        const qtyInput = document.getElementById('productQty');
        const addBtn = document.getElementById('addToCartBtn');
        const optionCbs = document.querySelectorAll('.product-option-cb');
        const priceDisplay = document.getElementById('productTotalPrice');

        if (!addBtn) return;

        const basePrice = parseFloat(addBtn.dataset.basePrice) || 0;

        const updatePrice = () => {
            let optionsPrice = 0;
            optionCbs.forEach(cb => {
                if (cb.checked) {
                    optionsPrice += parseFloat(cb.dataset.price) || 0;
                }
            });
            const qty = parseInt(qtyInput?.value || '1');
            const total = (basePrice + optionsPrice) * qty;
            if (priceDisplay) {
                priceDisplay.textContent = total.toFixed(2).replace('.', ',') + ' €';
            }
        };

        if (qtyMinus && qtyInput) {
            qtyMinus.addEventListener('click', () => {
                const val = parseInt(qtyInput.value);
                if (val > 1) { qtyInput.value = val - 1; updatePrice(); }
            });
        }

        if (qtyPlus && qtyInput) {
            qtyPlus.addEventListener('click', () => {
                const val = parseInt(qtyInput.value);
                if (val < 20) { qtyInput.value = val + 1; updatePrice(); }
            });
        }

        optionCbs.forEach(cb => cb.addEventListener('change', updatePrice));

        addBtn.addEventListener('click', () => {
            const productId = addBtn.dataset.productId;
            const qty = parseInt(qtyInput?.value || '1');
            const restaurantId = document.getElementById('currentRestaurantId')?.value || 1;
            const selectedOptions = [];
            optionCbs.forEach(cb => {
                if (cb.checked) selectedOptions.push(cb.value);
            });

            this.addToCart(productId, qty, restaurantId, selectedOptions);
        });
    },

    // ── Cart API ─────────────────────────────────────────────
    async addToCart(productId, quantity, restaurantId, options) {
        try {
            const res = await this.apiPost('/api/cart/add', {
                product_id: productId,
                quantity: quantity,
                restaurant_id: restaurantId,
                options: options
            });

            if (res.success) {
                this.showToast(res.message || 'Ajouté au panier !', 'success');
                this.updateCartBadgeValue(res.count);
            } else {
                this.showToast(res.message || 'Erreur', 'error');
            }
        } catch (err) {
            this.showToast('Erreur de connexion.', 'error');
        }
    },

    async updateCartBadge() {
        try {
            const res = await this.apiGet('/api/cart/get');
            if (res.success) {
                this.updateCartBadgeValue(res.count);
            }
        } catch (e) {
            // silently fail
        }
    },

    updateCartBadgeValue(count) {
        const badge = document.getElementById('cartBadge');
        if (badge) {
            badge.textContent = count || 0;
            badge.style.display = count > 0 ? 'flex' : 'none';
        }
    },

    // ── Cart Page ────────────────────────────────────────────
    initCartPage() {
        const cartItemsList = document.getElementById('cartItemsList');
        if (!cartItemsList) return;

        this.loadCart();

        const placeOrderBtn = document.getElementById('placeOrderBtn');
        if (placeOrderBtn) {
            placeOrderBtn.addEventListener('click', () => this.placeOrder());
        }
    },

    async loadCart() {
        const cartItemsList = document.getElementById('cartItemsList');
        const cartLoading = document.getElementById('cartLoading');
        const cartEmpty = document.getElementById('cartEmpty');
        const cartSummary = document.getElementById('cartSummary');

        if (!cartItemsList) return;

        try {
            const res = await this.apiGet('/api/cart/get');

            if (cartLoading) cartLoading.style.display = 'none';

            if (!res.success || !res.cart || res.cart.length === 0) {
                if (cartEmpty) cartEmpty.style.display = '';
                if (cartSummary) cartSummary.style.display = 'none';
                cartItemsList.innerHTML = '';
                return;
            }

            if (cartEmpty) cartEmpty.style.display = 'none';
            if (cartSummary) cartSummary.style.display = '';

            this.renderCartItems(res.cart);
            this.updateCartTotals(res.total);
            this.updateCartBadgeValue(res.count);

            // Restaurant info
            const restInfo = document.getElementById('cartRestaurantInfo');
            if (restInfo && res.restaurant_id) {
                restInfo.textContent = '📍 Restaurant #' + res.restaurant_id;
            }

        } catch (err) {
            if (cartLoading) cartLoading.textContent = 'Erreur de chargement du panier.';
        }
    },

    renderCartItems(cart) {
        const container = document.getElementById('cartItemsList');
        if (!container) return;

        container.innerHTML = cart.map(item => `
            <div class="cart-item" data-key="${this.escapeHtml(item.key)}">
                <div class="cart-item__image">🍔</div>
                <div class="cart-item__info">
                    <div class="cart-item__name">${this.escapeHtml(item.name)}</div>
                    ${item.option_names && item.option_names.length > 0
                        ? `<div class="cart-item__options">${item.option_names.map(o => this.escapeHtml(o)).join(', ')}</div>`
                        : ''}
                    <div class="cart-item__price">${((item.price + (item.options_price || 0)) * item.quantity).toFixed(2).replace('.', ',')} €</div>
                </div>
                <div class="cart-item__actions">
                    <div class="cart-item__qty">
                        <button onclick="App.updateCartItem('${this.escapeHtml(item.key)}', ${item.quantity - 1})">−</button>
                        <span>${item.quantity}</span>
                        <button onclick="App.updateCartItem('${this.escapeHtml(item.key)}', ${item.quantity + 1})">+</button>
                    </div>
                    <button class="cart-item__remove" onclick="App.removeCartItem('${this.escapeHtml(item.key)}')">🗑️</button>
                </div>
            </div>
        `).join('');
    },

    updateCartTotals(subtotal) {
        const tax = subtotal * 0.10;
        const total = subtotal + tax;

        const elSub = document.getElementById('cartSubtotal');
        const elTax = document.getElementById('cartTax');
        const elTotal = document.getElementById('cartTotal');

        if (elSub) elSub.textContent = subtotal.toFixed(2).replace('.', ',') + ' €';
        if (elTax) elTax.textContent = tax.toFixed(2).replace('.', ',') + ' €';
        if (elTotal) elTotal.textContent = total.toFixed(2).replace('.', ',') + ' €';
    },

    async updateCartItem(cartKey, quantity) {
        try {
            const res = await this.apiPost('/api/cart/update', {
                cart_key: cartKey,
                quantity: quantity
            });
            if (res.success) {
                this.loadCart();
            }
        } catch (e) {
            this.showToast('Erreur', 'error');
        }
    },

    async removeCartItem(cartKey) {
        try {
            const res = await this.apiPost('/api/cart/remove', {
                cart_key: cartKey
            });
            if (res.success) {
                this.loadCart();
            }
        } catch (e) {
            this.showToast('Erreur', 'error');
        }
    },

    // ── Place Order ──────────────────────────────────────────
    async placeOrder() {
        const btn = document.getElementById('placeOrderBtn');
        const name = document.getElementById('customerName')?.value?.trim();
        const phone = document.getElementById('customerPhone')?.value?.trim();
        const notes = document.getElementById('orderNotes')?.value?.trim();

        if (!name) {
            this.showToast('Veuillez entrer votre nom.', 'error');
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Envoi en cours...';

        try {
            const res = await this.apiPost('/api/order/place', {
                customer_name: name,
                customer_phone: phone,
                notes: notes
            });

            if (res.success) {
                const orderNumber = document.getElementById('orderNumber');
                if (orderNumber) orderNumber.textContent = res.order_number;

                const modal = document.getElementById('orderSuccessModal');
                if (modal) modal.classList.add('open');

                this.updateCartBadgeValue(0);
            } else {
                this.showToast(res.message || 'Erreur lors de la commande.', 'error');
                btn.disabled = false;
                btn.textContent = 'Valider la commande ✓';
            }
        } catch (e) {
            this.showToast('Erreur de connexion.', 'error');
            btn.disabled = false;
            btn.textContent = 'Valider la commande ✓';
        }
    },

    // ── API Helpers ──────────────────────────────────────────
    async apiGet(endpoint) {
        const res = await fetch(this.baseUrl + endpoint, {
            headers: { 'Accept': 'application/json' }
        });
        return res.json();
    },

    async apiPost(endpoint, data) {
        const res = await fetch(this.baseUrl + endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': this.csrfToken
            },
            body: JSON.stringify({
                ...data,
                _csrf_token: this.csrfToken
            })
        });
        return res.json();
    },

    // ── Toast Notifications ──────────────────────────────────
    showToast(message, type = 'success') {
        const existing = document.querySelector('.toast');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.className = `toast toast--${type}`;
        toast.innerHTML = `<span>${this.escapeHtml(message)}</span>`;
        toast.style.cssText = `
            position: fixed;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            background: ${type === 'success' ? '#06d6a0' : '#ef476f'};
            color: #fff;
            padding: .75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            font-size: .9rem;
            z-index: 9999;
            box-shadow: 0 4px 20px rgba(0,0,0,.2);
            animation: toastIn .3s ease;
            max-width: 90vw;
            text-align: center;
        `;

        // Add animation keyframes if not already added
        if (!document.getElementById('toastStyles')) {
            const style = document.createElement('style');
            style.id = 'toastStyles';
            style.textContent = `
                @keyframes toastIn { from { opacity:0; transform:translateX(-50%) translateY(20px); } to { opacity:1; transform:translateX(-50%) translateY(0); } }
                @keyframes toastOut { from { opacity:1; } to { opacity:0; transform:translateX(-50%) translateY(20px); } }
            `;
            document.head.appendChild(style);
        }

        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'toastOut .3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    },

    // ── Utility ──────────────────────────────────────────────
    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = String(text);
        return div.innerHTML;
    }
};

// Boot
document.addEventListener('DOMContentLoaded', () => App.init());
