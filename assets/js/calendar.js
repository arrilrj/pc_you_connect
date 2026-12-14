function initBookingCalendar(rootId, opts = {}) {
  const root = document.getElementById(rootId);
  if (!root) return null;
  const MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  const WD = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  let current = new Date();
  current.setDate(1);
  const facilitySelect = opts.facilitySelect ? document.getElementById(opts.facilitySelect) : null;
  let facilityId = opts.facilityId || (facilitySelect ? parseInt(facilitySelect.value, 10) : 0) || 0;
  let monthData = {};
  let selectedKey = '';

  const keyOf = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[char]);

  root.innerHTML = `
    <div class="cal-head">
      <button type="button" class="cal-nav" data-dir="-1" aria-label="Previous month"><i class="bi bi-chevron-left"></i></button>
      <span class="cal-title"></span>
      <button type="button" class="cal-nav" data-dir="1" aria-label="Next month"><i class="bi bi-chevron-right"></i></button>
    </div>
    <div class="cal-grid cal-weekdays">${WD.map(w => `<span>${w}</span>`).join('')}</div>
    <div class="cal-grid cal-days"></div>
    <div class="cal-legend">
      <span><span class="cal-dot busy"></span>Booked</span>
      <span><span class="cal-dot pending"></span>Pending</span>
      <span><span class="cal-dot unavailable"></span>Unavailable</span>
      <span><span class="cal-dot free"></span>Available</span>
    </div>`;

  const titleEl = root.querySelector('.cal-title');
  const daysEl = root.querySelector('.cal-days');

  async function load() {
    const ym = `${current.getFullYear()}-${String(current.getMonth()+1).padStart(2,'0')}`;
    titleEl.textContent = `${MONTHS[current.getMonth()]} ${current.getFullYear()}`;
    daysEl.innerHTML = '<div class="cal-loading"><span class="spinner-border spinner-border-sm"></span></div>';
    try {
      const res = await fetch(`${window.BASE_URL}/actions/reservation.php?action=calendar&month=${ym}&facility_id=${facilityId}`);
      monthData = (await res.json()).days || {};
    } catch (err) { monthData = {}; }
    render();
  }

  function render() {
    daysEl.innerHTML = '';
    const start = new Date(current.getFullYear(), current.getMonth(), 1).getDay();
    const total = new Date(current.getFullYear(), current.getMonth() + 1, 0).getDate();
    const today = new Date(); today.setHours(0,0,0,0);
    for (let i = 0; i < start; i++) daysEl.appendChild(document.createElement('span'));
    for (let d = 1; d <= total; d++) {
      const dt = new Date(current.getFullYear(), current.getMonth(), d);
      const key = keyOf(dt);
      const info = monthData[key] || {};
      const closures = info.unavailable || [];
      const beforeMinDate = Boolean(opts.minDate && key < opts.minDate);
      const el = document.createElement('button');
      el.type = 'button';
      el.dataset.key = key;
      let cls = 'cal-day free';
      if (closures.length) cls = 'cal-day unavailable';
      else if (info.approved) cls = 'cal-day busy';
      else if (info.pending) cls = 'cal-day pending';
      if (dt < today || beforeMinDate) cls += ' past';
      if (dt.getTime() === today.getTime()) cls += ' today';
      if (key === selectedKey) cls += ' selected';
      el.className = cls;
      const cnt = (info.approved || 0) + (info.pending || 0);
      el.innerHTML = `<span class="d">${d}</span>` + (cnt ? `<span class="cal-count">${cnt}</span>` : (closures.length ? '<span class="cal-count">×</span>' : ''));
      el.title = closures.length
        ? `Unavailable: ${closures.map(c => `${c.facility} — ${c.reason || 'Unavailable'}`).join('; ')}`
        : (info.approved ? `${info.approved} booked` : (info.pending ? `${info.pending} pending` : 'Available'));
      if (beforeMinDate) {
        el.disabled = true;
        el.title = 'Reservations need at least 3 days notice';
      }
      if (opts.disableUnavailable && facilityId && closures.some(c => Number(c.facility_id) === facilityId)) {
        el.disabled = true;
        el.setAttribute('aria-label', `${key}: unavailable`);
      }
      el.addEventListener('click', () => {
        selectDay(key);
        if (opts.onSelect) opts.onSelect(key);
      });
      daysEl.appendChild(el);
    }
  }

  async function loadDay(date) {
    const box = document.getElementById(opts.dayBox);
    if (!box) return;
    box.innerHTML = '<div class="muted-sm"><span class="spinner-border spinner-border-sm me-1"></span>Loading…</div>';
    try {
      const res = await fetch(`${window.BASE_URL}/actions/reservation.php?action=day&date=${date}&facility_id=${facilityId}`);
      const data = await res.json();
      const items = data.items || [];
      const closures = data.unavailable || [];
      const label = new Date(date + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' });
      if (!items.length && !closures.length) {
        box.innerHTML = `<div class="fw-bold mb-2" style="font-size:13.5px">${label}</div>
          <div class="empty-sm" style="padding:14px"><i class="bi bi-check-circle"></i>No bookings — fully available.</div>`;
        return;
      }
      box.innerHTML = `<div class="fw-bold mb-2" style="font-size:13.5px">${label}${items.length ? ` · ${items.length} booking${items.length > 1 ? 's' : ''}` : ''}</div>` +
        closures.map(c => `
          <div class="calendar-unavailable row-sep">
            <div class="fw-semibold"><i class="bi bi-slash-circle me-1"></i>${escapeHtml(c.facility)} unavailable</div>
            <div class="muted-sm">${escapeHtml(c.unavailable_reason || 'Unavailable')}</div>
            <div class="muted-sm" style="font-size:11px">${c.unavailable_start_date && c.unavailable_end_date
              ? `${escapeHtml(c.unavailable_start_date)} – ${escapeHtml(c.unavailable_end_date)}`
              : 'No date range set'}</div>
          </div>`).join('') +
        items.map(i => `
          <div class="d-flex align-items-center gap-2 row-sep">
            <span class="item-thumb sm"><i class="bi bi-door-open"></i></span>
            <div class="flex-grow-1">
              <div class="fw-semibold" style="font-size:13px">${escapeHtml(i.facility)}</div>
              <div class="muted-sm">${escapeHtml(i.start)} – ${escapeHtml(i.end)} · ${escapeHtml(i.purpose)}</div>
              ${i.requester ? `<div class="muted-sm" style="font-size:11px"><i class="bi bi-person me-1"></i>${escapeHtml(i.requester)}</div>` : ''}
            </div>
            <span class="badge badge-soft ${i.status === 'approved' ? 'soft-success' : 'soft-warning'}">${escapeHtml(i.status.toUpperCase())}</span>
          </div>`).join('');
    } catch (err) {
      box.innerHTML = '<div class="muted-sm">Could not load bookings.</div>';
    }
  }

  function selectDay(key) {
    const day = root.querySelector(`.cal-day[data-key="${key}"]`);
    if (!day || day.disabled) return;
    selectedKey = key;
    root.querySelectorAll('.cal-day').forEach(el => el.classList.toggle('selected', el.dataset.key === key));
    loadDay(key);
  }

  root.querySelectorAll('.cal-nav').forEach(b => b.addEventListener('click', () => {
    current.setMonth(current.getMonth() + parseInt(b.dataset.dir, 10));
    load();
  }));

  if (facilitySelect) {
    facilitySelect.addEventListener('change', () => {
      facilityId = parseInt(facilitySelect.value, 10) || 0;
      load().then(() => {
        const selectedDay = selectedKey
          ? root.querySelector(`.cal-day[data-key="${selectedKey}"]`)
          : null;
        if (opts.disableUnavailable && selectedKey && (!selectedDay || selectedDay.disabled)) {
          selectedKey = '';
          if (selectedDay) selectedDay.classList.remove('selected');
          if (opts.onSelectionInvalidated) opts.onSelectionInvalidated();
        }
      });
    });
  }

  load().then(() => {
    if (!opts.minDate) selectDay(keyOf(new Date()));
  });

  return { reload: load, selectDay };
}