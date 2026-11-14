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

Alpine.start();
document.addEventListener('DOMContentLoaded', () => createIcons({ icons }));