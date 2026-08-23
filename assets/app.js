/* Timeless browser state machine: views declare data, this file owns effects. */
(function () {
  const STORAGE = { view: 'timeless_view', saved: 'timeless_saved_picks' };
  const domain = {
    toggleId(ids, id) {
      return ids.includes(id) ? ids.filter(item => item !== id) : [...ids, id];
    },
    serializeFilters(state, keys) {
      const params = new URLSearchParams();
      keys.forEach(key => { if (state[key] !== undefined && state[key] !== '') params.set(key, state[key]); });
      return params.toString();
    },
    nextIndex(index, length, direction) {
      if (!length) return 0;
      return (index + direction + length) % length;
    },
  };
  const root = typeof window !== 'undefined' ? window : globalThis;
  root.timelessDomain = domain;
  const readJson = (key, fallback) => {
    try { return JSON.parse(localStorage.getItem(key)) || fallback; } catch (_) { return fallback; }
  };

  window.timelessState = function (config) {
    return {
      ...config,
      view: localStorage.getItem(STORAGE.view) || config.view || 'list',
      saved_picks: readJson(STORAGE.saved, []),
      transition(event, payload) {
        const transitions = {
          SET_VIEW: () => {
            this.view = payload;
            localStorage.setItem(STORAGE.view, this.view);
          },
          TOGGLE_SAVE: () => {
            this.saved_picks = domain.toggleId(this.saved_picks, payload);
            localStorage.setItem(STORAGE.saved, JSON.stringify(this.saved_picks));
            if (this.preset === 'saved') this.apply();
          },
          SET_PRESET: () => {
            this.preset = this.preset === payload ? '' : payload;
            this.apply();
          },
          RESET_FILTERS: () => {
            ['preset', 'q', 'min_longevity', 'max_price', 'max_mileage', 'make',
              'transmission', 'fuel', 'body_type', 'lat', 'lng', 'max_dist_km']
              .forEach(key => { this[key] = ''; });
            this.sort = 'deal';
            this.apply();
          },
          LOCATE: () => navigator.geolocation?.getCurrentPosition(({ coords }) => {
            this.lat = coords.latitude;
            this.lng = coords.longitude;
            this.max_dist_km = this.max_dist_km || 35;
            this.sort = 'distance';
            this.apply();
          }),
          SET_FIELD: () => { this[payload.key] = payload.value; },
          TOGGLE_FIELD: () => { this[payload.key] = !this[payload.key]; },
          TOGGLE_REPAIR: () => {
            this.expanded = this.expanded === payload ? null : payload;
          },
        };
        transitions[event]?.();
      },
      setView(view) { this.transition('SET_VIEW', view); },
      isSaved(id) { return this.saved_picks.includes(id); },
      toggleSave(id) { this.transition('TOGGLE_SAVE', id); },
      setPreset(preset) { this.transition('SET_PRESET', preset); },
      resetFilters() { this.transition('RESET_FILTERS'); },
      locate() { this.transition('LOCATE'); },
      setField(key, value) { this.transition('SET_FIELD', { key, value }); },
      toggleField(key) { this.transition('TOGGLE_FIELD', { key }); },
      toggleRepair(index) { this.transition('TOGGLE_REPAIR', index); },
      qs() {
        const params = new URLSearchParams(domain.serializeFilters(this, [
          'preset', 'q', 'min_longevity', 'max_price', 'max_mileage', 'make',
          'transmission', 'fuel', 'body_type', 'sort', 'lat', 'lng', 'max_dist_km'
        ]));
        if (this.preset === 'saved' && this.saved_picks.length) {
          params.set('saved_ids', this.saved_picks.join(','));
        }
        return params.toString();
      },
      apply() {
        htmx.ajax('GET', '/?' + this.qs(), {
          target: '#results', swap: 'innerHTML', indicator: '#loading'
        });
      },
    };
  };

  window.timeAgo = function (iso) {
    if (!iso) return '—';
    const diff = Math.floor((Date.now() - new Date(iso).getTime()) / 60000);
    if (diff < 1) return 'just now';
    if (diff < 60) return diff + 'm ago';
    if (diff < 1440) return Math.floor(diff / 60) + 'h ago';
    return Math.floor(diff / 1440) + 'd ago';
  };

  window.dealCarousel = function () {
    return {
      atStart: true, atEnd: false,
      init() { this.updateScroll(); window.addEventListener('resize', () => this.updateScroll()); },
      updateScroll() {
        const track = this.$refs.track;
        if (!track) return;
        this.atStart = track.scrollLeft < 4;
        this.atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
        const page = Math.round(track.scrollLeft / 316);
        this.$el.querySelectorAll('.deal-carousel__dot').forEach((dot, i) => {
          dot.classList.toggle('deal-carousel__dot--active', i === page);
        });
      },
      scrollBy(direction) { this.$refs.track?.scrollBy({ left: direction * 632, behavior: 'smooth' }); },
    };
  };

  window.timelessGallery = function (media) {
    return {
      media: media || [], index: 0,
      current() { return this.media[this.index] || null; },
      move(direction) { this.index = domain.nextIndex(this.index, this.media.length, direction); },
      select(index) { this.index = index; },
    };
  };

  window.showShortcutHelp = function () {
    const existing = document.querySelector('[data-shortcut-help]');
    if (existing) { existing.remove(); return; }
    const dialog = document.createElement('dialog');
    dialog.dataset.shortcutHelp = '';
    dialog.className = 'shortcut-help surface';
    dialog.innerHTML = '<form method="dialog"><div class="u-flex u-flex-between u-mb-3"><h2>Keyboard map</h2><button class="icon-button" aria-label="Close">×</button></div><dl><dt><kbd>/</kbd></dt><dd>Focus search</dd><dt><kbd>g</kbd></dt><dd>Gallery view</dd><dt><kbd>l</kbd></dt><dd>List view</dd><dt><kbd>r</kbd></dt><dd>Reader view</dd><dt><kbd>j</kbd> <kbd>k</kbd></dt><dd>Next / previous car or image</dd><dt><kbd>s</kbd></dt><dd>Save current car</dd><dt><kbd>?</kbd></dt><dd>Show this map</dd></dl></form>';
    document.body.appendChild(dialog);
    dialog.showModal();
  };

  if (typeof document !== 'undefined') document.addEventListener('keydown', event => {
    const target = event.target;
    const typing = target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement || target instanceof HTMLSelectElement || target.isContentEditable;
    if (typing && event.key !== 'Escape') return;
    const key = event.key.toLowerCase();
    const feed = document.querySelector('[x-data^="timelessState"]');
    if (key === '/' && !typing) { event.preventDefault(); document.querySelector('[data-feed-search]')?.focus(); return; }
    if (key === '?' && !typing) { event.preventDefault(); window.showShortcutHelp(); return; }
    if (key === 'g' && feed?._x_dataStack?.[0]) { event.preventDefault(); feed._x_dataStack[0].setView('gallery'); return; }
    if (key === 'l' && feed?._x_dataStack?.[0]) { event.preventDefault(); feed._x_dataStack[0].setView('list'); return; }
    if (key === 'r' && feed?._x_dataStack?.[0]) { event.preventDefault(); feed._x_dataStack[0].setView('reader'); return; }
    if (key === 's') document.querySelector('[data-save-car]')?.click();
    if (event.key === 'ArrowRight') { event.preventDefault(); document.querySelector('[data-gallery-next], [data-next-car]')?.click(); }
    if (event.key === 'ArrowLeft') { event.preventDefault(); document.querySelector('[data-gallery-prev], [data-prev-car]')?.click(); }
    if (key === 'j') document.querySelector('[data-gallery-next], [data-next-car]')?.click();
    if (key === 'k') document.querySelector('[data-gallery-prev], [data-prev-car]')?.click();
  });

  if (typeof document !== 'undefined') document.body?.addEventListener('htmx:afterSwap', event => {
    if (window.Alpine && typeof Alpine.initTree === 'function') Alpine.initTree(event.detail.target);
  });
}());

if (typeof module !== 'undefined') module.exports = { domain: globalThis.timelessDomain };
