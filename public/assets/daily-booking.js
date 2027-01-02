(() => {
  const calendar = document.getElementById('booking-calendar');
  if (!calendar) return;

  const checkIn = document.getElementById('check-in');
  const checkOut = document.getElementById('check-out');
  const title = document.getElementById('calendar-title');
  const error = document.getElementById('calendar-error');
  const submit = document.getElementById('booking-submit');
  const adminRate = document.getElementById('admin-nightly-rate');
  const roomSelect = document.getElementById('admin-room');
  let submitting = false;
  const roomNote = document.getElementById('admin-room-note');
  let roomRequest = 0;
  let readyRange = '';
  let availableRoomCount = 0;
  const dayLabels = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
  const firstMonth = calendar.dataset.firstMonth;
  const lastMonth = calendar.dataset.lastMonth;
  const maxCheckIn = calendar.dataset.maxCheckIn;
  const today = calendar.dataset.today;
  const months = new Map();
  let month = calendar.dataset.initialMonth || firstMonth;
  let start = checkIn.value || '';
  let end = checkOut.value || '';
  let preview = '';
  let pointerStart = null;
  let suppressClick = false;

  const plusDays = (date, days) => {
    const d = new Date(`${date}T12:00:00Z`);
    d.setUTCDate(d.getUTCDate() + days);
    return d.toISOString().slice(0, 10);
  };
  const label = date => date ? new Intl.DateTimeFormat('id-ID', {day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC'}).format(new Date(`${date}T12:00:00Z`)) : 'Pilih tanggal';
  const nightsBetween = (a, b) => Math.round((Date.parse(`${b}T12:00:00Z`) - Date.parse(`${a}T12:00:00Z`)) / 86400000);
  const showError = message => { error.hidden = !message; error.textContent = message || ''; };
  const getMonth = async key => {
    if (months.has(key)) return months.get(key);
    const response = await fetch(`${calendar.dataset.url}?month=${encodeURIComponent(key)}`, {headers: {'Accept': 'application/json'}});
    if (response.status === 429) throw new Error('Terlalu banyak permintaan kalender. Tunggu sebentar lalu coba kembali.');
    if (!response.ok) throw new Error('Kalender gagal dimuat. Coba muat ulang halaman.');
    const days = (await response.json()).days;
    months.set(key, days);
    return days;
  };
  const refreshSummary = () => {
    checkIn.value = start;
    checkOut.value = end;
    document.getElementById('stay-check-in').textContent = label(start);
    document.getElementById('stay-check-out').textContent = label(end);
    const count = start && end ? nightsBetween(start, end) : 0;
    const rate = adminRate ? Number(adminRate.value) : window.dailyRate;
    const validRate = Number.isInteger(rate) && rate >= 1 && rate <= 1000000000;
    document.getElementById('booking-total').textContent = count > 0 && validRate
      ? `${count} malam × Rp ${rate.toLocaleString('id-ID')} = Rp ${(count * rate).toLocaleString('id-ID')}`
      : count > 0 ? 'Isi tarif per malam yang valid untuk menghitung total.'
      : start ? 'Pilih tanggal keluar untuk menghitung total.' : 'Pilih tanggal di kalender untuk menghitung total.';
    submit.disabled = submitting || count < 1 || !validRate || (!!roomSelect && (readyRange !== start + ':' + end || availableRoomCount === 0));
  };
  const refreshRooms = async () => {
    if (!roomSelect) return;
    const request = ++roomRequest;
    const range = start + ':' + end;
    const preferred = roomSelect.value || roomSelect.dataset.old;
    roomSelect.dataset.old = '';
    readyRange = '';
    availableRoomCount = 0;
    roomSelect.disabled = true;
    roomSelect.replaceChildren(new Option('Pilih tanggal menginap terlebih dahulu', ''));
    refreshSummary();
    if (!start || !end) { roomNote.textContent = 'Pilih rentang tanggal untuk melihat kamar tersedia.'; return; }
    roomNote.textContent = 'Memeriksa ketersediaan kamar…';
    try {
      const params = new URLSearchParams({check_in: start, check_out: end});
      const response = await fetch(roomSelect.dataset.url + '?' + params, {headers: {'Accept': 'application/json'}, cache: 'no-store'});
      if (!response.ok) throw new Error('Gagal memeriksa kamar. Pilih ulang tanggal.');
      const {rooms} = await response.json();
      if (request !== roomRequest) return;
      availableRoomCount = rooms.length;
      readyRange = range;
      roomSelect.replaceChildren(new Option(rooms.length ? 'Pilih otomatis dari kamar tersedia' : 'Tidak ada kamar tersedia', ''));
      rooms.forEach(room => roomSelect.add(new Option('#' + room.number + ' · Lantai ' + room.floor, room.id)));
      if (rooms.some(room => String(room.id) === preferred)) roomSelect.value = preferred;
      roomSelect.disabled = rooms.length === 0;
      roomNote.textContent = rooms.length ? rooms.length + ' kamar tersedia untuk seluruh rentang.' : 'Tidak ada satu kamar yang tersedia untuk seluruh rentang. Pilih tanggal lain.';
    } catch (e) {
      if (request !== roomRequest) return;
      roomNote.textContent = e.message;
    }
    refreshSummary();
  };
  const paintSelection = () => {
    calendar.querySelectorAll('button[data-date]').forEach(day => {
      const date = day.dataset.date;
      day.classList.toggle('is-start', date === start);
      day.classList.toggle('is-end', date === end);
      day.classList.toggle('is-in-range', !!start && !!(end || preview) && date > start && date < (end || preview));
      day.setAttribute('aria-pressed', date === start || date === end ? 'true' : 'false');
    });
  };
  const render = async () => {
    showError('');
    title.textContent = new Intl.DateTimeFormat('id-ID', {month: 'long', year: 'numeric', timeZone: 'UTC'}).format(new Date(`${month}-01T12:00:00Z`));
    document.getElementById('calendar-prev').disabled = month <= firstMonth;
    document.getElementById('calendar-next').disabled = month >= lastMonth;
    calendar.textContent = 'Memuat kalender…';
    try {
      const days = await getMonth(month);
      calendar.replaceChildren();
      dayLabels.forEach(name => { const el = document.createElement('span'); el.className = 'weekday'; el.textContent = name; calendar.append(el); });
      const [year, number] = month.split('-').map(Number);
      const offset = (new Date(Date.UTC(year, number - 1, 1)).getUTCDay() + 6) % 7;
      for (let i = 0; i < offset; i++) { const el = document.createElement('span'); el.className = 'day empty'; calendar.append(el); }
      Object.entries(days).forEach(([date, count]) => {
        const day = document.createElement('button'); day.type = 'button'; day.className = `day ${count > 0 ? 'free' : 'full'}`;
        day.dataset.date = date;
        day.disabled = date < today || (!start && date > maxCheckIn);
        day.title = count > 0 ? `${label(date)} · ${count} kamar tersedia` : `${label(date)} · penuh (hanya bisa menjadi tanggal keluar)`;
        day.setAttribute('aria-label', day.title);
        const number = document.createElement('b'); number.textContent = Number(date.slice(-2));
        const availability = document.createElement('small'); availability.textContent = count > 0 ? `${count} kamar` : 'Penuh';
        day.append(number, availability); calendar.append(day);
      });
      paintSelection();
    } catch (e) { calendar.replaceChildren(); showError(e.message); }
  };
  const validateRange = async (from, until) => {
    const length = nightsBetween(from, until);
    if (length < 1 || length > 30) throw new Error('Pilih 1–30 malam. Tanggal keluar harus setelah tanggal masuk.');
    for (let date = from; date < until; date = plusDays(date, 1)) {
      const days = await getMonth(date.slice(0, 7));
      if ((days[date] || 0) < 1) throw new Error(`Kamar penuh pada ${label(date)}. Pilih tanggal lain.`);
    }
  };
  const choose = async date => {
    if (date < today) return;
    showError('');
    if (!start || end || date <= start) {
      if (date > maxCheckIn || !(await getMonth(date.slice(0, 7)))[date]) { showError('Tanggal masuk harus memiliki kamar tersedia.'); return; }
      start = date; end = ''; preview = '';
    } else {
      try { await validateRange(start, date); end = date; preview = ''; }
      catch (e) { showError(e.message); return; }
    }
    refreshSummary(); paintSelection(); refreshRooms();
  };
  calendar.addEventListener('click', event => {
    if (suppressClick) { suppressClick = false; return; }
    const button = event.target.closest('button[data-date]');
    if (button && !button.disabled) choose(button.dataset.date);
  });
  calendar.addEventListener('pointerdown', event => {
    const day = event.target.closest('button[data-date]');
    pointerStart = day && !day.disabled && day.classList.contains('free') ? day.dataset.date : null;
  });
  calendar.addEventListener('pointermove', event => {
    if (!pointerStart || event.buttons !== 1) return;
    const hover = document.elementFromPoint(event.clientX, event.clientY)?.closest('button[data-date]')?.dataset.date;
    if (hover && hover > pointerStart) { preview = hover; paintSelection(); }
  });
  calendar.addEventListener('pointerup', event => {
    if (!pointerStart) return;
    const target = document.elementFromPoint(event.clientX, event.clientY)?.closest('button[data-date]')?.dataset.date;
    const from = pointerStart; pointerStart = null; preview = '';
    if (target && target > from) {
      suppressClick = true;
      setTimeout(() => { suppressClick = false; }, 0);
      start = ''; end = '';
      choose(from).then(() => choose(target));
    } else paintSelection();
  });
  calendar.addEventListener('pointercancel', () => { pointerStart = null; preview = ''; paintSelection(); });
  document.getElementById('calendar-prev').addEventListener('click', () => { const [y, m] = month.split('-').map(Number); month = new Date(Date.UTC(y, m - 2, 1)).toISOString().slice(0, 7); render(); });
  document.getElementById('calendar-next').addEventListener('click', () => { const [y, m] = month.split('-').map(Number); month = new Date(Date.UTC(y, m, 1)).toISOString().slice(0, 7); render(); });
  const submitLabel = submit.textContent;
  document.getElementById('booking-form').addEventListener('submit', event => {
    if (submitting) { event.preventDefault(); return; }
    if (!start || !end || (roomSelect && (readyRange !== start + ':' + end || !availableRoomCount))) {
      event.preventDefault();
      showError('Pilih tanggal masuk dan keluar terlebih dahulu.');
      return;
    }
    submitting = true;
    submit.disabled = true;
    submit.textContent = 'Memproses reservasi…';
  });
  // Browsers can restore the form from their back/forward cache.
  window.addEventListener('pageshow', () => {
    submitting = false;
    submit.textContent = submitLabel;
    refreshSummary();
  });
  adminRate?.addEventListener('input', refreshSummary);
  refreshSummary(); render(); refreshRooms();
})();


