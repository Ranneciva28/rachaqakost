(() => {
  const status = document.getElementById('admin-payment-status');
  const fields = document.getElementById('admin-payment-fields');
  if (!status || !fields) return;
  const refresh = () => {
    const paid = status.value === 'PAID';
    fields.hidden = !paid;
    fields.querySelectorAll('input,select').forEach(control => { control.disabled = !paid; });
  };
  status.addEventListener('change', refresh);
  refresh();
})();
