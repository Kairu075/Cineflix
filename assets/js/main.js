/* =========================================
   CINEFLIX - MAIN JS
   ========================================= */

/* ── NAVBAR SCROLL ── */
const navbar = document.getElementById('navbar');
if (navbar) {
    window.addEventListener('scroll', () => {
        navbar.classList.toggle('scrolled', window.scrollY > 60);
    }, { passive: true });
}

/* ── MOBILE NAV ── */
const navToggle      = document.getElementById('navToggle');
const mobileNav      = document.getElementById('mobileNav');
const mobileClose    = document.getElementById('mobileNavClose');
const mobileBackdrop = document.getElementById('mobileNavBackdrop');

function openMobileNav() {
    mobileNav.classList.add('open');
    mobileBackdrop.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeMobileNav() {
    mobileNav.classList.remove('open');
    mobileBackdrop.classList.remove('open');
    document.body.style.overflow = '';
}

if (navToggle)      navToggle.addEventListener('click', openMobileNav);
if (mobileClose)    mobileClose.addEventListener('click', closeMobileNav);
if (mobileBackdrop) mobileBackdrop.addEventListener('click', closeMobileNav);

/* ── USER DROPDOWN — fixed: use click, not hover ── */
const navUser   = document.querySelector('.nav-user');
const dropdown  = document.querySelector('.user-dropdown');

if (navUser && dropdown) {
    // Remove CSS hover; use click toggle instead
    navUser.addEventListener('click', function(e) {
        e.stopPropagation();
        const isOpen = dropdown.classList.contains('dropdown-open');
        dropdown.classList.toggle('dropdown-open', !isOpen);
    });

    // Close when clicking anywhere outside
    document.addEventListener('click', function() {
        dropdown.classList.remove('dropdown-open');
    });

    // Prevent clicks inside dropdown from closing it
    dropdown.addEventListener('click', function(e) {
        e.stopPropagation();
    });
}

/* ── FLASH AUTO-DISMISS ── */
const flashMsg = document.getElementById('flashMsg');
if (flashMsg) {
    setTimeout(() => {
        flashMsg.style.transition = 'opacity 0.5s, transform 0.5s';
        flashMsg.style.opacity = '0';
        flashMsg.style.transform = 'translateX(20px)';
        setTimeout(() => flashMsg.remove(), 500);
    }, 4500);
}

/* ── TOAST NOTIFICATION ── */
function showToast(message, type = 'info') {
    const t = document.createElement('div');
    t.className = `flash-message flash-${type}`;
    t.style.cssText = 'top:80px;right:20px;z-index:9999;animation:slideInRight 0.35s ease;';
    t.innerHTML = `<span>${message}</span>
        <button class="flash-close" onclick="this.parentElement.remove()" style="position:absolute;right:10px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>`;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity 0.4s'; setTimeout(() => t.remove(), 400); }, 3500);
}

/* ── MODAL ── */
function openModal(id) {
    const el = document.getElementById(id);
    if (el) { el.classList.add('open'); document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
    const el = document.getElementById(id);
    if (el) { el.classList.remove('open'); document.body.style.overflow = ''; }
}
document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) { o.classList.remove('open'); document.body.style.overflow = ''; } });
});

/* ── SEAT MAP CLASS ── */
class SeatMap {
    constructor(opts) {
        this.scheduleId   = opts.scheduleId;
        this.selectedSeats = new Map(); // seatId -> {label, price, type}
        this.maxSeats     = opts.maxSeats || 10;
        this.init();
    }

    init() {
        document.querySelectorAll('.seat:not(.seat-booked)').forEach(el => {
            el.addEventListener('click', () => this.toggle(el));
        });
    }

    toggle(el) {
        const id    = el.dataset.seatId;
        const label = el.dataset.label;
        const type  = el.dataset.type;
        const price = parseFloat(el.dataset.price);

        if (this.selectedSeats.has(id)) {
            this.selectedSeats.delete(id);
            el.classList.remove('seat-selected');
            el.classList.add('seat-available');
        } else {
            if (this.selectedSeats.size >= this.maxSeats) {
                showToast(`Maximum ${this.maxSeats} seats per booking.`, 'warning');
                return;
            }
            this.selectedSeats.set(id, { label, price, type });
            el.classList.remove('seat-available');
            el.classList.add('seat-selected');
        }

        this.renderSummary();
    }

    remove(id) {
        const el = document.querySelector(`.seat[data-seat-id="${id}"]`);
        if (el) { el.classList.remove('seat-selected'); el.classList.add('seat-available'); }
        this.selectedSeats.delete(id);
        this.renderSummary();
    }

    renderSummary() {
        const entries  = Array.from(this.selectedSeats.entries());
        const display  = document.getElementById('selectedSeatsDisplay');
        const countEl  = document.getElementById('seatCount');
        const totalEl  = document.getElementById('seatTotal');
        const idsInput = document.getElementById('selectedSeatIds');

        let total = 0;
        if (display) {
            display.innerHTML = entries.length
                ? entries.map(([id, s]) => {
                    total += s.price;
                    return `<span class="seat-chip">${s.label}
                        <button class="seat-chip-remove" onclick="seatMap.remove('${id}')" type="button">&times;</button>
                    </span>`;
                }).join('')
                : `<span style="color:var(--text-muted);font-size:13px;">No seats selected</span>`;
        }
        if (!entries.length) { entries.forEach(([,s]) => total += s.price); }

        if (countEl)  countEl.textContent  = entries.length;
        if (totalEl)  totalEl.textContent  = formatPrice(total);
        if (idsInput) idsInput.value       = entries.map(([id]) => id).join(',');

        updateGrandTotal();
    }

    getTotal() {
        let t = 0;
        this.selectedSeats.forEach(s => t += s.price);
        return t;
    }
}

let seatMap;
function initSeatMap(opts) { seatMap = new SeatMap(opts); }

/* ── FOOD ORDER ── */
const foodOrders = {};

function updateQty(foodId, delta, price) {
    const cur = foodOrders[foodId]?.qty || 0;
    const nxt = Math.max(0, cur + delta);
    if (nxt === 0) delete foodOrders[foodId];
    else foodOrders[foodId] = { qty: nxt, price: parseFloat(price) };

    const el = document.getElementById(`qty-${foodId}`);
    if (el) el.textContent = nxt;

    updateFoodTotal();
    updateGrandTotal();
}

function updateFoodTotal() {
    let t = 0;
    Object.values(foodOrders).forEach(o => t += o.qty * o.price);
    const el = document.getElementById('foodTotal');
    if (el) el.textContent = formatPrice(t);
    return t;
}

function getFoodTotal() {
    let t = 0;
    Object.values(foodOrders).forEach(o => t += o.qty * o.price);
    return t;
}

function updateGrandTotal() {
    const st = seatMap ? seatMap.getTotal() : 0;
    const ft = getFoodTotal();
    const grand = st + ft;

    const el  = document.getElementById('grandTotal');
    const inp = document.getElementById('grandTotalInput');
    const fo  = document.getElementById('foodOrdersInput');

    if (el)  el.textContent = formatPrice(grand);
    if (inp) inp.value      = grand.toFixed(2);
    if (fo)  fo.value       = JSON.stringify(foodOrders);
}

/* ── PAYMENT SELECTION ── */
function selectPayment(method) {
    document.querySelectorAll('.payment-option').forEach(el => el.classList.remove('selected'));
    const sel = document.querySelector(`.payment-option[data-method="${method}"]`);
    if (sel) sel.classList.add('selected');

    const inp = document.getElementById('paymentMethodInput');
    if (inp) inp.value = method;

    document.querySelectorAll('.payment-detail').forEach(el => el.style.display = 'none');
    const det = document.getElementById(`pay-${method}`);
    if (det) det.style.display = 'block';
}

/* ── COUNTDOWN TIMER ── */
function startCountdown(seconds, onExpire) {
    const el = document.getElementById('reserveTimer');
    if (!el) return;

    let rem = seconds;
    const iv = setInterval(() => {
        rem--;
        const m = Math.floor(rem / 60);
        const s = rem % 60;
        el.textContent = `${m}:${String(s).padStart(2, '0')}`;

        const wrap = el.closest('.countdown-timer');
        if (rem <= 60 && wrap) wrap.classList.add('urgent');
        if (rem <= 0) { clearInterval(iv); if (onExpire) onExpire(); }
    }, 1000);

    return iv;
}

/* ── BOOKING VALIDATION ── */
function validateBookingForm() {
    if (!seatMap || seatMap.selectedSeats.size === 0) {
        showToast('Please select at least one seat.', 'error');
        return false;
    }
    const method = document.getElementById('paymentMethodInput')?.value;
    if (!method) {
        showToast('Please select a payment method.', 'error');
        return false;
    }
    return true;
}

/* ── UTILITY ── */
function formatPrice(amt) {
    return 'P' + parseFloat(amt || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function printTicket() { window.print(); }

function filterTable(inputId, tableId) {
    const q = document.getElementById(inputId)?.value.toLowerCase() || '';
    document.querySelectorAll(`#${tableId} tbody tr`).forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

/* ── STAR RATING INPUT ── */
function initStarRating(container) {
    const stars = container.querySelectorAll('.star-input');
    const input = container.querySelector('input[name="rating"]');

    stars.forEach((star, i) => {
        star.addEventListener('mouseenter', () => {
            stars.forEach((s, j) => s.classList.toggle('hovered', j <= i));
        });
        star.addEventListener('click', () => {
            input.value = i + 1;
            stars.forEach((s, j) => s.classList.toggle('selected', j <= i));
        });
    });

    container.addEventListener('mouseleave', () => {
        stars.forEach(s => s.classList.remove('hovered'));
    });
}

document.querySelectorAll('.star-rating-input').forEach(initStarRating);

/* ── CARD NUMBER FORMATTING ── */
document.querySelectorAll('.card-number-input').forEach(input => {
    input.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').replace(/(.{4})/g, '$1 ').trim().slice(0, 19);
    });
});

/* ── LAZY IMAGES ── */
const imgObserver = new IntersectionObserver(entries => {
    entries.forEach(e => {
        if (e.isIntersecting) {
            const img = e.target;
            if (img.dataset.src) { img.src = img.dataset.src; delete img.dataset.src; }
            imgObserver.unobserve(img);
        }
    });
});
document.querySelectorAll('img[data-src]').forEach(img => imgObserver.observe(img));
