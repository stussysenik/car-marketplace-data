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

  /* ═══════════════════════════════════════════════════════
     Magazine CoverFlow — vanilla 3D deck.
     No htmx, no Alpine: this owns its own tiny state machine
     (active index) and paints transforms imperatively. The
     detail rail reads from a JSON payload embedded in the DOM,
     so flipping never hits the network.

     Layout model: every card is absolutely centered in the
     track. We push each one around in 3D with --ry / --tz /
     --tx / --scale / --opacity based on its distance d from
     the active index. d=0 faces you; d±1 angle back; farther
     cards recede and fade. Pure CSS applies the transform.
     ═══════════════════════════════════════════════════════ */
  window.timelessMagazine = function () {
    const REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    return {
      index: 0,
      cards: [],
      data: [],
      count: 0,
      els: {},
      tilt: { x: 0, y: 0 },
      wheelLock: false,

      init() {
        const root = this.$el || document.querySelector('[data-magazine]');
        if (!root) return;
        this.els.root = root;
        this.els.track = root.querySelector('[data-magazine-track]');
        this.els.detail = root.querySelector('[data-magazine-detail]');
        this.els.count = root.querySelector('[data-magazine-count]');
        this.cards = Array.from(root.querySelectorAll('[data-magazine-card]'));
        this.count = this.cards.length;
        if (!this.count) return;

        // Read the embedded dataset (falls back to deriving from cards).
        const payload = root.querySelector('[data-magazine-data]');
        if (payload) {
          try { this.data = JSON.parse(payload.textContent) || []; } catch (_) { this.data = []; }
        }

        // Active index defaults to the card marked [data-active].
        const activeIdx = this.cards.findIndex(c => c.hasAttribute('data-active'));
        this.index = activeIdx >= 0 ? activeIdx : 0;

        this.bind();
        this.position();
        this.renderDetail();
        // Re-paint once layout & fonts settle so widths are correct.
        requestAnimationFrame(() => this.position());
      },

      bind() {
        if (REDUCED) return;
        const prev = this.els.root.querySelector('[data-magazine-prev]');
        const next = this.els.root.querySelector('[data-magazine-next]');
        prev?.addEventListener('click', () => this.move(-1));
        next?.addEventListener('click', () => this.move(1));

        // Click a side card to bring it forward.
        this.cards.forEach((card, i) => {
          card.addEventListener('click', (e) => {
            if (i !== this.index) {
              e.preventDefault();
              this.goTo(i);
            }
          });
        });

        // Pointer tilt on the active card — the "teenager swiping" feel.
        const stage = this.els.root.querySelector('.magazine__stage');
        stage?.addEventListener('pointermove', (e) => {
          const rect = stage.getBoundingClientRect();
          const px = (e.clientX - rect.left) / rect.width - 0.5;
          const py = (e.clientY - rect.top) / rect.height - 0.5;
          this.tilt.x = px; this.tilt.y = py;
          this.applyTilt();
        });
        stage?.addEventListener('pointerleave', () => {
          this.tilt.x = 0; this.tilt.y = 0; this.applyTilt();
        });

        // Wheel / trackpad — step one card per notch.
        stage?.addEventListener('wheel', (e) => {
          if (this.wheelLock) return;
          const delta = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : e.deltaY;
          if (Math.abs(delta) < 12) return;
          e.preventDefault();
          this.move(delta > 0 ? 1 : -1);
          this.wheelLock = true;
          setTimeout(() => { this.wheelLock = false; }, 420);
        }, { passive: false });

        // Touch swipe.
        let startX = 0, startY = 0, swiping = false;
        stage?.addEventListener('touchstart', (e) => {
          startX = e.touches[0].clientX; startY = e.touches[0].clientY; swiping = true;
        }, { passive: true });
        stage?.addEventListener('touchend', (e) => {
          if (!swiping) return;
          swiping = false;
          const dx = e.changedTouches[0].clientX - startX;
          const dy = e.changedTouches[0].clientY - startY;
          if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) this.move(dx < 0 ? 1 : -1);
        });

        // Keyboard — arrows + j/k, shared with the global handler's intent.
        this._onKey = (e) => {
          const typing = e.target instanceof HTMLInputElement || e.target instanceof HTMLTextAreaElement
            || e.target instanceof HTMLSelectElement || e.target.isContentEditable;
          if (typing) return;
          if (e.key === 'ArrowRight' || e.key === 'j') { e.preventDefault(); this.move(1); }
          else if (e.key === 'ArrowLeft' || e.key === 'k') { e.preventDefault(); this.move(-1); }
        };
        document.addEventListener('keydown', this._onKey);
      },

      move(dir) { this.goTo(this.index + dir); },

      goTo(i) {
        if (REDUCED) return;
        // Wrap around — the deck is a loop.
        this.index = (i + this.count) % this.count;
        this.position();
        this.renderDetail();
      },

      /* The CoverFlow math. d = distance from active card.
         Front card: full size, facing you, well forward in Z.
         Neighbours: rotate around Y, slide sideways, drop back.
         Far cards: fade + shrink so the eye stays on the spread. */
      position() {
        if (!this.cards.length) return;
        const n = this.count;
        for (let i = 0; i < n; i++) {
          let d = i - this.index;
          // Shortest wrap distance so the deck loops both ways.
          if (d > n / 2) d -= n;
          if (d < -n / 2) d += n;
          const ad = Math.abs(d);

          const ry = d * 38;                       // rotate around vertical axis
          const tx = d * 240;                      // spread sideways
          const tz = -ad * 160 - (d === 0 ? 120 : 0); // recede; active pops forward
          const scale = Math.max(0.6, 1 - ad * 0.12);
          const opacity = ad > 3 ? 0 : 1 - ad * 0.18;
          const zIndex = 100 - ad;

          const card = this.cards[i];
          card.style.setProperty('--ry', ry + 'deg');
          card.style.setProperty('--tx', tx + 'px');
          card.style.setProperty('--tz', tz + 'px');
          card.style.setProperty('--scale', scale.toFixed(3));
          card.style.setProperty('--opacity', opacity.toFixed(3));
          card.style.zIndex = zIndex;
          card.style.pointerEvents = ad > 3 ? 'none' : 'auto';
          if (d === 0) card.setAttribute('data-active', '');
          else card.removeAttribute('data-active');
        }
      },

      applyTilt() {
        const active = this.cards[this.index];
        if (!active) return;
        const rx = (-this.tilt.y * 6).toFixed(2);
        const ry = (this.tilt.x * 8 + parseFloat(active.style.getPropertyValue('--ry'))).toFixed(2);
        active.style.setProperty('--rx', rx + 'deg');
        // Layer tilt onto the existing --ry without disturbing position().
        active.style.transform =
          'rotateX(var(--rx,0deg)) rotateY(' + ry + 'deg) translateZ(var(--tz,0px)) translateX(var(--tx,0px)) scale(var(--scale,1))';
      },

      /* Paint the detail rail from the embedded dataset. Rebuilds the
         inner HTML — cheap, and only on card change. */
      renderDetail() {
        const d = this.data[this.index];
        if (!d || !this.els.detail) return;
        const marketPct = d.market_pct || 0;
        const marketCls = marketPct > 5 ? 'badge--above' : (marketPct < -5 ? 'badge--below' : 'badge--market');
        const marketLbl = marketPct > 5 ? '+' + marketPct + '%' : (marketPct < -5 ? marketPct + '%' : 'market');
        const marketBadge = '<span class="badge ' + marketCls + '">' + marketLbl + '</span>';
        const ratingHtml = d.rating_type !== 'standard'
          ? '<span class="tag ' + d.rating_class + '">' + d.rating_label + '</span>' : '';
        const urgencyHtml = d.urgency ? '<span class="tag tag--warning">⚠ ' + d.urgency + '</span>' : '';
        const fmt = (v) => Number(v).toLocaleString('en-US');
        const rows = [
          ['TCO 200k', fmt(d.tco) + ' Kč'],
          ['vs market', marketBadge],
          ['repairs/yr', fmt(d.avg_annual_repair_czk) + ' Kč'],
          ['mileage', fmt(d.mileage_km) + ' km'],
          ['engine', d.engine],
          ['timing', d.timing],
          ['transmission', d.transmission],
          ['fuel', d.fuel],
        ];
        let stats = '';
        rows.forEach(([k, v]) => {
          stats += '<div class="magazine-detail__row"><span class="magazine-detail__key">' + k + '</span>'
            + '<span class="magazine-detail__val">' + v + '</span></div>';
        });

        this.els.detail.innerHTML =
          '<div class="magazine-detail__inner">'
          + '<div class="magazine-detail__left">'
          + '<span class="score-ring score-ring--lg">' + scoreRingInner(d.longevity_score) + '</span>'
          + '<div class="magazine-detail__score-caption"><span class="u-text-mono">' + d.longevity_score + '</span> longevity</div>'
          + '</div>'
          + '<div class="magazine-detail__mid">'
          + '<a href="' + d.url + '" class="magazine-detail__title">' + d.title + '</a>'
          + '<div class="magazine-detail__trim">' + (d.trim || '') + ' <span class="text-tertiary">·</span> ' + d.engine + '</div>'
          + '<div class="magazine-detail__rating">' + ratingHtml + '</div>'
          + '</div>'
          + '<div class="magazine-detail__right">'
          + '<div class="magazine-detail__stats">' + stats + '</div>'
          + '<div class="magazine-detail__urgency">' + urgencyHtml + '</div>'
          + '<div class="magazine-detail__actions u-mt-3"><a href="' + d.url + '" class="btn-apply">Open dossier →</a></div>'
          + '</div>'
          + '</div>';

        if (this.els.count) this.els.count.textContent = (this.index + 1);
      },

      destroy() {
        if (this._onKey) document.removeEventListener('keydown', this._onKey);
      },
    };
  };

  /* Tiny SVG ring builder shared with the server-side score_ring_inner. */
  function scoreRingInner(score) {
    const r = 14, circ = 2 * Math.PI * r;
    const offset = circ - (score / 100) * circ;
    const color = score >= 85 ? 'var(--success)' : (score >= 70 ? 'var(--warning)' : 'var(--danger)');
    return '<svg viewBox="0 0 32 32"><circle class="score-ring__track" cx="16" cy="16" r="' + r + '"/>'
      + '<circle class="score-ring__fill" cx="16" cy="16" r="' + r + '" stroke="' + color
      + '" stroke-dasharray="' + circ + '" stroke-dashoffset="' + offset + '"/></svg>'
      + '<span class="score-ring__label">' + score + '</span>';
  }

  /* Boot: enhance every [data-magazine] once the DOM is ready. */
  function bootMagazine() {
    document.querySelectorAll('[data-magazine]').forEach(root => {
      // Skip if Alpine already grabbed it.
      if (root._x_dataStack && root._x_dataStack.length) return;
      const api = window.timelessMagazine();
      api.$el = root;
      api.init();
      root.__magazine = api;
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootMagazine);
  } else {
    bootMagazine();
  }
}());

if (typeof module !== 'undefined') module.exports = { domain: globalThis.timelessDomain };
