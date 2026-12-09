(() => {
  const month = document.getElementById('booking-month');
  const calendar = document.getElementById('booking-calendar');
  const checkIn = document.getElementById('check-in');
  const checkOut = document.getElementById('check-out');
  const total = document.getElementById('booking-total');
  if (!month || !calendar) return;
  const names = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
  const formatDate = date => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
  const render = async () => {
    calendar.textContent = 'Memuat kalender…';
    try {
      const response = await fetch(`${month.dataset.url}?month=${encodeURIComponent(month.value)}`, {headers: {'Accept': 'application/json'}});
      if (!response.ok) throw new Error();
      const days = (await response.json()).days;
      calendar.replaceChildren();
      names.forEach(name => { const el = document.createElement('span'); el.className = 'weekday'; el.textContent = name; calendar.append(el); });
      const [year, monthNumber] = month.value.split('-').map(Number);
      const offset = (new Date(year, monthNumber - 1, 1).getDay() + 6) % 7;
      for (let i = 0; i < offset; i++) { const el = document.createElement('span'); el.className = 'day empty'; calendar.append(el); }
      Object.entries(days).forEach(([date, count]) => {
        const el = document.createElement('div'); el.className = `day ${count > 0 ? 'free' : 'full'}`;
        const num = document.createElement('b'); num.textContent = Number(date.slice(-2));
        const label = document.createElement('small'); label.textContent = count > 0 ? `${count} kamar` : 'Penuh';
        el.append(num, label); calendar.append(el);
      });
    } catch { calendar.textContent = 'Kalender belum dapat dimuat. Silakan coba lagi.'; }
  };
  const updateTotal = () => {
    const start = checkIn.value ? new Date(`${checkIn.value}T00:00:00`) : null;
    const end = checkOut.value ? new Date(`${checkOut.value}T00:00:00`) : null;
    const nights = start && end ? Math.round((end - start) / 86400000) : 0;
    total.textContent = nights > 0 ? `${nights} malam · Rp ${(nights * window.dailyRate).toLocaleString('id-ID')}` : 'Pilih tanggal untuk menghitung total.';
  };
  month.addEventListener('change', render);
  checkIn.addEventListener('change', updateTotal);
  checkOut.addEventListener('change', updateTotal);
  render(); updateTotal();
})();
