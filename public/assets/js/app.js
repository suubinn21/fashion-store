document.addEventListener('DOMContentLoaded', () => {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    window.FS_CSRF = csrfMeta ? csrfMeta.getAttribute('content') : '';

    const mobileToggle = document.getElementById('mobile-menu-toggle');
    const mobileDrawer = document.getElementById('mobile-drawer');
    if (mobileToggle && mobileDrawer) {
        mobileToggle.addEventListener('click', () => {
            mobileDrawer.classList.toggle('open');
        });
        window.addEventListener('resize', () => {
            if (window.innerWidth > 768) {
                mobileDrawer.classList.remove('open');
            }
        });
    }

    const opsToggle = document.getElementById('ops-sidebar-toggle');
    const opsSidebar = document.getElementById('ops-sidebar');
    if (opsToggle && opsSidebar) {
        opsToggle.addEventListener('click', () => {
            opsSidebar.classList.toggle('open');
        });
    }

    // Product detail interactive Size x Color matrix
    const variantDataEl = document.getElementById('product-variants-json');
    if (variantDataEl) {
        const variants = JSON.parse(variantDataEl.textContent || '[]');
        let selectedColor = null;
        let selectedSize = null;

        const priceEl = document.getElementById('pd-price');
        const skuEl = document.getElementById('pd-sku');
        const stockEl = document.getElementById('pd-stock');
        const variantInput = document.getElementById('pd-variant-id');
        const addBtn = document.getElementById('pd-add-btn');
        const qtyInput = document.getElementById('pd-qty');

        const formatVnd = (n) => new Intl.NumberFormat('vi-VN').format(Math.round(Number(n))) + '₫';

        const updateSelection = () => {
            let match = variants.find(v => v.color_name === selectedColor && v.size_name === selectedSize);
            if (!match && selectedColor) {
                match = variants.find(v => v.color_name === selectedColor && v.available > 0) || variants.find(v => v.color_name === selectedColor);
                if (match) selectedSize = match.size_name;
            }
            if (!match && variants.length > 0) {
                match = variants.find(v => v.available > 0) || variants[0];
                selectedColor = match.color_name;
                selectedSize = match.size_name;
            }

            document.querySelectorAll('[data-color-btn]').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-color-btn') === selectedColor);
            });
            document.querySelectorAll('[data-size-btn]').forEach(btn => {
                const sz = btn.getAttribute('data-size-btn');
                const vForColorSize = variants.find(v => v.color_name === selectedColor && v.size_name === sz);
                btn.classList.toggle('active', sz === selectedSize);
                btn.classList.toggle('disabled', !vForColorSize || Number(vForColorSize.available) <= 0);
            });

            if (match) {
                const avail = Number(match.available);
                if (priceEl) priceEl.textContent = formatVnd(match.price);
                if (skuEl) skuEl.textContent = match.sku;
                if (variantInput) variantInput.value = match.id;
                if (stockEl) {
                    if (avail > 0) {
                        stockEl.textContent = `Còn ${avail} sản phẩm khả dụng`;
                        stockEl.className = 'status-badge badge-green';
                    } else {
                        stockEl.textContent = 'Tạm hết hàng';
                        stockEl.className = 'status-badge badge-red';
                    }
                }
                if (addBtn) {
                    addBtn.disabled = avail <= 0;
                    addBtn.textContent = avail > 0 ? 'Thêm vào giỏ hàng' : 'Biến thể tạm hết hàng';
                }
                if (qtyInput && avail > 0) {
                    qtyInput.max = String(avail);
                    if (Number(qtyInput.value) > avail) qtyInput.value = String(avail);
                }
            }
        };

        document.querySelectorAll('[data-color-btn]').forEach(btn => {
            btn.addEventListener('click', () => {
                selectedColor = btn.getAttribute('data-color-btn');
                updateSelection();
            });
        });
        document.querySelectorAll('[data-size-btn]').forEach(btn => {
            btn.addEventListener('click', () => {
                selectedSize = btn.getAttribute('data-size-btn');
                updateSelection();
            });
        });
        updateSelection();
    }

    // Checkout live coupon & total preview
    const couponBtn = document.getElementById('btn-apply-coupon');
    if (couponBtn) {
        const subtotal = Number(document.getElementById('co-subtotal')?.dataset.val || 0);
        const shipRadios = document.querySelectorAll('input[name="shipping_provider_code"]');
        const loyaltyInput = document.getElementById('co-redeem-points');
        const couponInput = document.getElementById('co-coupon-code');
        const couponMsg = document.getElementById('co-coupon-msg');
        let currentDiscount = 0;
        let currentShipDiscount = 0;

        const formatVnd = (n) => new Intl.NumberFormat('vi-VN').format(Math.round(Number(n))) + '₫';

        const recalcSummary = () => {
            const checkedShip = document.querySelector('input[name="shipping_provider_code"]:checked');
            const shipFee = Number(checkedShip?.dataset.fee || 30000);
            const effShip = Math.max(0, shipFee - currentShipDiscount);

            const pts = Math.max(0, Number(loyaltyInput?.value || 0));
            const maxLoyalty = Math.max(0, (subtotal - currentDiscount) * 0.5);
            const loyaltyMoney = Math.min(pts * 1000, maxLoyalty);

            const grandTotal = Math.max(0, subtotal - currentDiscount - loyaltyMoney) + effShip;

            const shipEl = document.getElementById('co-ship-display');
            const discEl = document.getElementById('co-discount-display');
            const loyEl = document.getElementById('co-loyalty-display');
            const totEl = document.getElementById('co-total-display');
            if (shipEl) shipEl.textContent = formatVnd(effShip);
            if (discEl) discEl.textContent = '-' + formatVnd(currentDiscount + currentShipDiscount);
            if (loyEl) loyEl.textContent = '-' + formatVnd(loyaltyMoney);
            if (totEl) totEl.textContent = formatVnd(grandTotal);
        };

        shipRadios.forEach(r => r.addEventListener('change', recalcSummary));
        if (loyaltyInput) loyaltyInput.addEventListener('input', recalcSummary);

        couponBtn.addEventListener('click', async () => {
            const code = (couponInput?.value || '').trim();
            if (!code) {
                currentDiscount = 0;
                currentShipDiscount = 0;
                if (couponMsg) couponMsg.textContent = '';
                recalcSummary();
                return;
            }
            const checkedShip = document.querySelector('input[name="shipping_provider_code"]:checked');
            const shipFee = Number(checkedShip?.dataset.fee || 30000);
            try {
                const res = await fetch('/api/coupons/preview', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.FS_CSRF },
                    body: JSON.stringify({ code, subtotal, shipping_fee: shipFee }),
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    currentDiscount = 0;
                    currentShipDiscount = 0;
                    if (couponMsg) {
                        couponMsg.textContent = json.error || 'Mã giảm giá không hợp lệ.';
                        couponMsg.style.color = '#DC2626';
                    }
                } else {
                    currentDiscount = Number(json.data.order_discount || 0);
                    currentShipDiscount = Number(json.data.shipping_discount || 0);
                    if (couponMsg) {
                        couponMsg.textContent = `Áp dụng thành công mã ${json.data.code} (-${formatVnd(json.data.total_discount)})`;
                        couponMsg.style.color = '#059669';
                    }
                }
            } catch {
                if (couponMsg) couponMsg.textContent = 'Không thể kiểm tra mã lúc này.';
            }
            recalcSummary();
        });
    }
});
