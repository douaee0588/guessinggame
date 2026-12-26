/* Dates déjà réservées : prévient avant l'envoi et bloque le bouton. Le serveur revérifie toujours. */
(() => {
  const LANG = (document.documentElement.lang || 'fr').slice(0, 2);
  const L = (fr, en, ar) => (LANG === 'en' ? en : LANG === 'ar' ? ar : fr);
  const box = document.querySelector('[data-booked]');
  const form = box && (box.closest('form') || document.querySelector('form.module-checkout'));
  if (!form) return;
  const periods = JSON.parse(box.dataset.booked);
  const alertBox = box.querySelector('.booked-alert');
  const wait = box.querySelector('.booked-wait');
  const button = form.querySelector('button[type=submit]:not(.booked-wait)');
  const locked = button.disabled;
  const field = (name) => (form.elements[name] ? form.elements[name].value : '');
  const pad = (n) => String(n).padStart(2, '0');
  const text = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
  const nextDay = (day, count) => { const d = new Date(`${day}T00:00`); d.setDate(d.getDate() + count); return text(d); };
  const chosen = () => {
    if (box.dataset.kind === 'car') return [field('pickup_at').slice(0, 16), field('return_at').slice(0, 16)];
    if (box.dataset.kind === 'item') return [`${field('start_date')}T00:00`, field('end_date') && nextDay(field('end_date'), 1)];
    if (box.dataset.kind === 'chef') { const day = field('event_at').slice(0, 10); return [`${day}T00:00`, day && nextDay(day, 1)]; }
    const day = field('date'); const units = Number(field('duration_units')) || 1;
    if (!day) return ['', ''];
    if (!form.elements.start_time) return [`${day}T00:00`, nextDay(day, units)];
    const end = new Date(`${day}T${field('start_time')}`); end.setHours(end.getHours() + units);
    return [`${day}T${field('start_time')}`, text(end)];
  };
  const check = () => {
    const [from, to] = chosen();
    const hit = from.length === 16 && to && periods.some(([a, b]) => a < to && b > from);
    alertBox.hidden = !hit;
    alertBox.textContent = hit ? L('Déjà réservé par un autre client à ces dates. Choisissez une autre date.', 'Already booked by another client on these dates. Choose another date.', 'محجوز من زبون آخر في هذه التواريخ. اختر تاريخا آخر.') : '';
    button.disabled = locked || hit;
    wait.hidden = !hit;
    [form.elements.wait_from.value, form.elements.wait_to.value] = hit ? [from, to] : ['', ''];
  };
  form.addEventListener('input', check);
  check();
})();
