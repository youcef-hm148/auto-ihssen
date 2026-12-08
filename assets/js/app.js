// AUTO IHSSEN — Client Interactivity & Form State Persistence
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile navigation toggle
    const mobileToggle = document.getElementById('mobile-nav-toggle');
    const navLinks = document.getElementById('primary-nav-links');
    if (mobileToggle && navLinks) {
        mobileToggle.addEventListener('click', () => {
            navLinks.classList.toggle('open');
        });
    }

    // 2. FAQ Accordion
    document.querySelectorAll('.faq-trigger').forEach((btn) => {
        btn.addEventListener('click', () => {
            const item = btn.closest('.faq-item');
            if (item) {
                item.classList.toggle('open');
            }
        });
    });

    // 3. Preserve booking form data across language switches
    const bookingForm = document.getElementById('booking-request-form');
    if (bookingForm) {
        const storageKey = 'auto_ihssen_booking_draft';
        try {
            const saved = sessionStorage.getItem(storageKey);
            if (saved) {
                const data = JSON.parse(saved);
                Object.keys(data).forEach((name) => {
                    const field = bookingForm.querySelector(`[name="${name}"]`);
                    if (field && !field.value && data[name]) {
                        field.value = data[name];
                    }
                });
            }
        } catch (e) {
            // ignore storage errors
        }

        const saveDraft = () => {
            try {
                const formData = new FormData(bookingForm);
                const obj = {};
                formData.forEach((v, k) => {
                    if (k !== 'csrf_token') obj[k] = v;
                });
                sessionStorage.setItem(storageKey, JSON.stringify(obj));
            } catch (e) {}
        };

        bookingForm.addEventListener('input', saveDraft);
        bookingForm.addEventListener('change', saveDraft);
        bookingForm.addEventListener('submit', () => {
            try {
                sessionStorage.removeItem(storageKey);
            } catch (e) {}
        });

        // Live price estimator
        const vehicleSelect = bookingForm.querySelector('[name="vehicle_id"]');
        const pickupInput = bookingForm.querySelector('[name="pickup_date"]');
        const returnInput = bookingForm.querySelector('[name="return_date"]');
        const estimatorBox = document.getElementById('booking-price-estimate');

        const updateEstimate = () => {
            if (!vehicleSelect || !pickupInput || !returnInput || !estimatorBox) return;
            const opt = vehicleSelect.options[vehicleSelect.selectedIndex];
            const daily = opt ? parseFloat(opt.dataset.daily || '0') : 0;
            const weekly = opt ? parseFloat(opt.dataset.weekly || '0') : 0;
            const currency = opt ? (opt.dataset.currency || 'DZD') : 'DZD';

            if (!pickupInput.value || !returnInput.value || !daily) {
                estimatorBox.style.display = 'none';
                return;
            }

            const start = new Date(pickupInput.value);
            const end = new Date(returnInput.value);
            const diffDays = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
            if (diffDays <= 0) {
                estimatorBox.style.display = 'none';
                return;
            }

            let total = diffDays * daily;
            if (weekly > 0 && diffDays >= 7) {
                const weeks = Math.floor(diffDays / 7);
                const rem = diffDays % 7;
                total = (weeks * weekly) + (rem * daily);
            }

            estimatorBox.style.display = 'flex';
            const daysEl = document.getElementById('estimate-days');
            const totalEl = document.getElementById('estimate-total');
            if (daysEl) daysEl.textContent = String(diffDays);
            if (totalEl) totalEl.textContent = `${total.toLocaleString()} ${currency}`;
        };

        if (vehicleSelect) vehicleSelect.addEventListener('change', updateEstimate);
        if (pickupInput) pickupInput.addEventListener('change', updateEstimate);
        if (returnInput) returnInput.addEventListener('change', updateEstimate);
        updateEstimate();
    }

    // 4. Vehicle Detail Gallery Switcher
    const mainPhoto = document.getElementById('vehicle-main-photo');
    document.querySelectorAll('.gallery-thumb').forEach((thumb) => {
        thumb.addEventListener('click', () => {
            if (mainPhoto && thumb.dataset.src) {
                mainPhoto.src = thumb.dataset.src;
            }
        });
    });

    // 5. Confirmation dialog for destructive admin actions
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (e) => {
            if (!window.confirm(el.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });
});
