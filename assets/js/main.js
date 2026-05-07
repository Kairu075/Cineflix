/* =========================================
   CINEFLIX — MAIN JS
   ========================================= */

/* NAVBAR SCROLL */
const navbar = document.getElementById('navbar');
if (navbar) {
    window.addEventListener('scroll', () => navbar.classList.toggle('scrolled', window.scrollY > 60), { passive: true });
}

/* MOBILE NAV */
const navToggle      = document.getElementById('navToggle');
const mobileNav      = document.getElementById('mobileNav');
const mobileClose    = document.getElementById('mobileNavClose');
const mobileBackdrop = document.getElementById('mobileNavBackdrop');
function openMobileNav()  { mobileNav.classList.add('open'); mobileBackdrop.classList.add('open'); document.body.style.overflow = 'hidden'; }
function closeMobileNav() { mobileNav.classList.remove('open'); mobileBackdrop.classList.remove('open'); document.body.style.overflow = ''; }
if (navToggle)      navToggle.addEventListener('click', openMobileNav);
if (mobileClose)    mobileClose.addEventListener('click', closeMobileNav);
if (mobileBackdrop) mobileBackdrop.addEventListener('click', closeMobileNav);

/* USER DROPDOWN — click based */
const navUser  = document.querySelector('.nav-user');
const dropdown = document.querySelector('.user-dropdown');
if (navUser && dropdown) {
    navUser.addEventListener('click', e => { e.stopPropagation(); dropdown.classList.toggle('dropdown-open'); });
    document.addEventListener('click', () => dropdown.classList.remove('dropdown-open'));
    dropdown.addEventListener('click', e => e.stopPropagation());
}

/* FLASH AUTO-DISMISS */
const flashMsg = document.getElementById('flashMsg');
if (flashMsg) {
    setTimeout(() => { flashMsg.style.transition = 'opacity 0.5s,transform 0.5s'; flashMsg.style.opacity = '0'; flashMsg.style.transform = 'translateX(20px)'; setTimeout(() => flashMsg.remove(), 500); }, 4500);
}

/* TOAST */
function showToast(msg, type = 'info') {
    const t = document.createElement('div');
    t.className = `flash-message flash-${type}`;
    t.style.cssText = 'top:80px;right:20px;z-index:9999;';
    t.innerHTML = `<span>${msg}</span><button class="flash-close" onclick="this.parentElement.remove()" style="position:absolute;right:10px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>`;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity 0.4s'; setTimeout(() => t.remove(), 400); }, 3500);
}

/* CONFIRM MODAL */
function openConfirmModal({ title, body, confirmText = 'Confirm', confirmClass = 'btn-primary', iconClass = 'confirm-icon-warning', onConfirm }) {
    document.getElementById('confirmModalTitle').textContent  = title;
    document.getElementById('confirmModalBody').textContent   = body;
    const btn = document.getElementById('confirmModalBtn');
    btn.textContent  = confirmText;
    btn.className    = `btn ${confirmClass}`;
    btn.onclick      = () => { closeModal('confirmModal'); onConfirm(); };
    const icon = document.getElementById('confirmModalIcon');
    if (icon) icon.className = `confirm-icon ${iconClass}`;
    openModal('confirmModal');
}

/* MODAL */
function openModal(id)  { const el = document.getElementById(id); if (el) { el.classList.add('open'); document.body.style.overflow = 'hidden'; } }
function closeModal(id) { const el = document.getElementById(id); if (el) { el.classList.remove('open'); document.body.style.overflow = ''; } }
document.querySelectorAll('.modal-overlay').forEach(o => {
    o.addEventListener('click', e => { if (e.target === o) { o.classList.remove('open'); document.body.style.overflow = ''; } });
});

/* SEAT MAP */
class SeatMap {
    constructor(opts) { this.selectedSeats = new Map(); this.maxSeats = opts.maxSeats || 10; this.init(); }
    init() { document.querySelectorAll('.seat:not(.seat-booked)').forEach(el => el.addEventListener('click', () => this.toggle(el))); }
    toggle(el) {
        const id = el.dataset.seatId, label = el.dataset.label, price = parseFloat(el.dataset.price), type = el.dataset.type;
        if (this.selectedSeats.has(id)) { this.selectedSeats.delete(id); el.classList.remove('seat-selected'); el.classList.add('seat-available'); }
        else {
            if (this.selectedSeats.size >= this.maxSeats) { showToast(`Maximum ${this.maxSeats} seats per booking.`, 'warning'); return; }
            this.selectedSeats.set(id, { label, price, type });
            el.classList.remove('seat-available'); el.classList.add('seat-selected');
        }
        this.renderSummary();
    }
    remove(id) { const el = document.querySelector(`.seat[data-seat-id="${id}"]`); if (el) { el.classList.remove('seat-selected'); el.classList.add('seat-available'); } this.selectedSeats.delete(id); this.renderSummary(); }
    renderSummary() {
        const entries = Array.from(this.selectedSeats.entries());
        const display = document.getElementById('selectedSeatsDisplay');
        const countEl = document.getElementById('seatCount');
        const totalEl = document.getElementById('seatTotal');
        const idsInput = document.getElementById('selectedSeatIds');
        let total = 0;
        if (display) display.innerHTML = entries.length ? entries.map(([id, s]) => { total += s.price; return `<span class="seat-chip">${s.label}<button class="seat-chip-remove" onclick="seatMap.remove('${id}')" type="button">&times;</button></span>`; }).join('') : '<span style="color:var(--text-muted);font-size:13px;">No seats selected</span>';
        if (!entries.length) entries.forEach(([,s]) => total += s.price);
        if (countEl)  countEl.textContent = entries.length;
        if (totalEl)  totalEl.textContent = formatPrice(total);
        if (idsInput) idsInput.value = entries.map(([id]) => id).join(',');
        updateGrandTotal();
    }
    getTotal() { let t = 0; this.selectedSeats.forEach(s => t += s.price); return t; }
}
let seatMap;
function initSeatMap(opts) { seatMap = new SeatMap(opts); }

/* FOOD */
const foodOrders = {};
function updateQty(foodId, delta, price) {
    const nxt = Math.max(0, (foodOrders[foodId]?.qty || 0) + delta);
    if (nxt === 0) delete foodOrders[foodId]; else foodOrders[foodId] = { qty: nxt, price: parseFloat(price) };
    const el = document.getElementById(`qty-${foodId}`); if (el) el.textContent = nxt;
    updateFoodTotal(); updateGrandTotal();
}
function updateFoodTotal() { let t = 0; Object.values(foodOrders).forEach(o => t += o.qty * o.price); const el = document.getElementById('foodTotal'); if (el) el.textContent = formatPrice(t); return t; }
function getFoodTotal()    { let t = 0; Object.values(foodOrders).forEach(o => t += o.qty * o.price); return t; }
function updateGrandTotal() {
    const grand = (seatMap ? seatMap.getTotal() : 0) + getFoodTotal();
    const el = document.getElementById('grandTotal'); if (el) el.textContent = formatPrice(grand);
    const inp = document.getElementById('grandTotalInput'); if (inp) inp.value = grand.toFixed(2);
    const fo  = document.getElementById('foodOrdersInput'); if (fo) fo.value = JSON.stringify(foodOrders);
}

/* PAYMENT */
function selectPayment(method) {
    document.querySelectorAll('.payment-option').forEach(el => el.classList.remove('selected'));
    document.querySelector(`.payment-option[data-method="${method}"]`)?.classList.add('selected');
    const inp = document.getElementById('paymentMethodInput'); if (inp) inp.value = method;
    document.querySelectorAll('.payment-detail').forEach(el => el.style.display = 'none');
    const det = document.getElementById(`pay-${method}`); if (det) det.style.display = 'block';
}

/* COUNTDOWN */
function startCountdown(seconds, onExpire) {
    const el = document.getElementById('reserveTimer'); if (!el) return;
    let rem = seconds;
    const iv = setInterval(() => {
        rem--;
        el.textContent = `${Math.floor(rem/60)}:${String(rem%60).padStart(2,'0')}`;
        const wrap = el.closest('.countdown-timer'); if (rem <= 60 && wrap) wrap.classList.add('urgent');
        if (rem <= 0) { clearInterval(iv); if (onExpire) onExpire(); }
    }, 1000);
    return iv;
}

/* BOOKING VALIDATION */
function validateBookingForm() {
    if (!seatMap || seatMap.selectedSeats.size === 0) { showToast('Please select at least one seat.', 'error'); return false; }
    if (!document.getElementById('paymentMethodInput')?.value) { showToast('Please select a payment method.', 'error'); return false; }
    return true;
}

/* MINI CALENDAR */
class MiniCalendar {
    constructor(containerId, availableDates, onSelect) {
        this.container = document.getElementById(containerId);
        this.available = new Set(availableDates);
        this.onSelect  = onSelect;
        this.today     = new Date(); this.today.setHours(0,0,0,0);
        this.current   = new Date(this.today);
        this.selected  = null;
        this.render();
    }
    fmt(d) { return d.toISOString().slice(0,10); }
    render() {
        const y = this.current.getFullYear(), m = this.current.getMonth();
        const first = new Date(y, m, 1), last = new Date(y, m+1, 0);
        const startDow = (first.getDay() + 6) % 7; // Mon=0
        const months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        let html = `<div class="mini-calendar"><div class="cal-header">
            <button class="cal-nav" id="calPrev"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15,18 9,12 15,6"/></svg></button>
            <div class="cal-title">${months[m]} ${y}</div>
            <button class="cal-nav" id="calNext"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9,18 15,12 9,6"/></svg></button>
        </div><div class="cal-grid">`;
        ['Mo','Tu','We','Th','Fr','Sa','Su'].forEach(d => { html += `<div class="cal-dow">${d}</div>`; });
        for (let i = 0; i < startDow; i++) html += `<div class="cal-day other-month"></div>`;
        for (let d = 1; d <= last.getDate(); d++) {
            const date = new Date(y, m, d); const ds = this.fmt(date);
            const isToday    = this.fmt(date) === this.fmt(this.today);
            const isSelected = ds === this.selected;
            const hasShows   = this.available.has(ds);
            const isPast     = date < this.today;
            let cls = 'cal-day';
            if (isToday) cls += ' today';
            if (isSelected) cls += ' selected';
            if (hasShows && !isPast) cls += ' has-shows';
            if (isPast) cls += ' other-month';
            html += `<div class="${cls}" data-date="${ds}">${d}</div>`;
        }
        html += `</div></div>`;
        this.container.innerHTML = html;
        this.container.querySelectorAll('.cal-day.has-shows').forEach(el => {
            el.addEventListener('click', () => { this.selected = el.dataset.date; this.render(); this.onSelect(el.dataset.date); });
        });
        document.getElementById('calPrev')?.addEventListener('click', () => { this.current.setMonth(this.current.getMonth()-1); this.render(); });
        document.getElementById('calNext')?.addEventListener('click', () => { this.current.setMonth(this.current.getMonth()+1); this.render(); });
    }
}

/* AJAX SHOWTIMES */
function loadShowtimes(movieId, branchId, date) {
    const panel = document.getElementById('showtimesPanel');
    if (!panel) return;
    panel.innerHTML = '<div class="showtimes-loading"><div class="loader-ring"></div></div>';
    const url = `/cineflix/user/api-showtimes.php?movie=${movieId}&date=${date}${branchId ? '&branch='+branchId : ''}`;
    fetch(url)
        .then(r => r.text())
        .then(html => { panel.innerHTML = html; })
        .catch(() => { panel.innerHTML = '<div class="empty-state" style="padding:32px"><p>Could not load showtimes.</p></div>'; });
}

/* UTIL */
function formatPrice(amt) { return 'P' + parseFloat(amt||0).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2}); }
function printTicket() { window.print(); }
function filterTable(inputId, tableId) {
    const q = document.getElementById(inputId)?.value.toLowerCase() || '';
    document.querySelectorAll(`#${tableId} tbody tr`).forEach(row => { row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none'; });
}

/* STAR RATING INPUT */
document.querySelectorAll('.star-rating-input').forEach(widget => {
    const stars = widget.querySelectorAll('.star-input');
    const input = widget.querySelector('input[name="rating"]');
    if (!stars.length || !input) return;
    let current = parseInt(input.value) || 0;
    function setStars(n) { stars.forEach((s,i) => s.setAttribute('fill', i < n ? 'var(--gold)' : 'none')); }
    setStars(current);
    stars.forEach((star, i) => {
        star.addEventListener('mouseenter', () => setStars(i+1));
        star.addEventListener('click', () => { current = i+1; input.value = current; setStars(current); });
    });
    widget.addEventListener('mouseleave', () => setStars(current));
});

/* CARD NUMBER FORMAT */
document.querySelectorAll('.card-number-input').forEach(input => {
    input.addEventListener('input', function() { this.value = this.value.replace(/\D/g,'').replace(/(.{4})/g,'$1 ').trim().slice(0,19); });
});

/* AVATAR PREVIEW */
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            const img = document.getElementById('avatarPreviewImg');
            const initials = document.getElementById('avatarInitials');
            if (img) { img.src = e.target.result; img.style.display = 'block'; }
            if (initials) initials.style.display = 'none';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

/* LAZY IMAGES */
const imgObserver = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { const img = e.target; if (img.dataset.src) { img.src = img.dataset.src; delete img.dataset.src; } imgObserver.unobserve(img); } });
});
document.querySelectorAll('img[data-src]').forEach(img => imgObserver.observe(img));
