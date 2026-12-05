document.addEventListener('DOMContentLoaded', () => {
  // Shared add/edit modal: fill on Edit, reset on Add.
  const modal = document.getElementById('fm');
  if (modal) modal.addEventListener('show.bs.modal', ev => {
    const form = modal.querySelector('form'); form.reset();
    const t = ev.relatedTarget;
    const row = t && t.dataset.row ? JSON.parse(t.dataset.row) : {};
    form.querySelector('[name=id]').value = row.id || '';
    Object.entries(row).forEach(([k, v]) => { const el = form.elements[k]; if (el && el.type !== 'hidden') el.value = v ?? ''; });
    modal.querySelector('.modal-title').textContent = (row.id ? 'Edit ' : 'Add ') + modal.dataset.label;
  });
  const s = document.getElementById('search');
  if (s) s.addEventListener('input', () => {
    const q = s.value.toLowerCase();
    document.querySelectorAll('#tbl tbody tr').forEach(tr => tr.hidden = !tr.textContent.toLowerCase().includes(q));
  });
  document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
  document.querySelectorAll('select[data-fill]').forEach(sel => sel.addEventListener('change', () => {
    const rate = sel.selectedOptions[0]?.dataset.rate, t = document.querySelector(sel.dataset.fill);
    if (rate && t) t.value = rate;
  }));
});

// Sign-up: compute age from birth date
document.addEventListener('DOMContentLoaded', () => {
  const b = document.getElementById('birth'), a = document.getElementById('age');
  if (!b || !a) return;
  const calc = () => {
    if (!b.value) { a.value = ''; return; }
    const d = new Date(b.value), t = new Date();
    let n = t.getFullYear() - d.getFullYear();
    if (t.getMonth() < d.getMonth() || (t.getMonth() === d.getMonth() && t.getDate() < d.getDate())) n--;
    a.value = n >= 0 ? n : '';
  };
  b.addEventListener('input', calc); calc();
});

// Show/hide password buttons
document.addEventListener('click', ev => {
  const b = ev.target.closest('[data-pw]'); if (!b) return;
  const i = document.querySelector(b.dataset.pw); i.type = i.type === 'password' ? 'text' : 'password';
  b.querySelector('i').className = 'bi ' + (i.type === 'password' ? 'bi-eye' : 'bi-eye-slash');
});
