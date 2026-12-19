import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import Sortable from 'sortablejs';
import { createIcons, icons } from 'lucide';

window.Alpine = Alpine;
window.Sortable = Sortable;

Alpine.plugin(focus);

Alpine.data('shell', () => ({
  mq: window.matchMedia('(max-width: 760px)'), mobile: false, open: true,
  init() {
    this.mobile = this.mq.matches; this.open = !this.mobile;
    this.mq.addEventListener('change', e => { this.mobile = e.matches; this.open = !e.matches; });
    window.addEventListener('keydown', e => { if (e.key === 'Escape' && this.mobile && this.open) this.close(); });
  },
  toggle() { this.open = !this.open; },
  close() { this.open = false; document.getElementById('nv-toggle')?.focus(); },
}));

Alpine.data('confirmDialog', () => ({
  show: false, title: '', message: '', okText: 'Hapus', form: null,
  ask(d) {
    this.form = d.form; this.title = d.title || 'Hapus data?';
    this.message = d.message || ''; this.okText = d.okText || 'Hapus';
    this.show = true;
    this.$nextTick(() => createIcons({ icons }));
  },
  cancel() { this.show = false; this.form = null; },
  accept() { const f = this.form; this.show = false; this.form = null; f && f.submit(); },
}));

// Semua form dengan atribut data-confirm memunculkan dialog, bukan confirm() bawaan browser
document.addEventListener('submit', (e) => {
  const f = e.target;
  if (f.dataset && f.dataset.confirm) {
    e.preventDefault();
    window.dispatchEvent(new CustomEvent('confirm-delete', { detail: {
      form: f, title: f.dataset.title, message: f.dataset.confirm, okText: f.dataset.ok,
    }}));
  }
}, true);

// Filter dan pencarian langsung (tanpa muat ulang halaman)
function liveFilters() {
  const form = document.querySelector('form[data-live]');
  if (!form) return;
  const regionSel = '[data-live-region]';
  let timer = null, ctrl = null;

  const params = () => {
    const p = new URLSearchParams();
    new FormData(form).forEach((v, k) => { const s = String(v).trim(); if (s !== '') p.append(k, s); });
    return p;
  };

  const syncUi = (p) => {
    const qs = p.toString();
    document.querySelectorAll('[data-live-link]').forEach(a => {
      a.href = a.dataset.liveLink + (qs ? '?' + qs : '');
    });
  };

  const run = async () => {
    const p = params(), qs = p.toString();
    const url = location.pathname + (qs ? '?' + qs : '');
    syncUi(p);
    const region = document.querySelector(regionSel);
    if (!region) return;

    ctrl?.abort();
    const mine = ctrl = new AbortController();
    region.style.opacity = '.6';
    try {
      const res = await fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
        signal: mine.signal,
      });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
      const fresh = doc.querySelector(regionSel);
      if (!fresh) { location.href = url; return; }   // mis. sesi habis -> halaman login
      region.innerHTML = fresh.innerHTML;
      history.replaceState(null, '', url);
      createIcons({ icons });
      window.dispatchEvent(new CustomEvent('live:updated'));
    } catch (e) {
      if (e.name !== 'AbortError') location.href = url;  // cadangan: muat halaman biasa
    } finally {
      if (ctrl === mine) region.style.opacity = '';
    }
  };

  form.addEventListener('submit', (e) => { e.preventDefault(); clearTimeout(timer); run(); });
  form.addEventListener('input', (e) => {
    if (e.target.name === 'q' && !e.isComposing) { clearTimeout(timer); timer = setTimeout(run, 250); }
  });
  form.addEventListener('change', (e) => {
    if (e.target.tagName === 'SELECT') { clearTimeout(timer); run(); }
  });
}
document.addEventListener('DOMContentLoaded', liveFilters);

Alpine.start();
document.addEventListener('DOMContentLoaded', () => createIcons({ icons }));