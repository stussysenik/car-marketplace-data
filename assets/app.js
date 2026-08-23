// Vanilla JS seam. Kept tiny — htmx handles server interactivity, Alpine handles
// client state. Only progressive-enhancement glue lives here.
(function () {
  // Re-initialize Alpine content swapped in by htmx.
  document.body.addEventListener('htmx:afterSwap', function (evt) {
    if (window.Alpine && typeof Alpine.initTree === 'function') {
      Alpine.initTree(evt.detail.target);
    }
  });

  // Deal carousel: snap-scroll with nav arrows + dots.
  window.dealCarousel = function () {
    return {
      atStart: true,
      atEnd: false,

      init() {
        this.updateScroll();
        // Re-check on resize
        window.addEventListener('resize', () => this.updateScroll());
      },

      updateScroll() {
        const t = this.$refs.track;
        if (!t) return;
        this.atStart = t.scrollLeft < 4;
        this.atEnd = t.scrollLeft + t.clientWidth >= t.scrollWidth - 4;
        // Update dots
        const dots = this.$el.querySelectorAll('.deal-carousel__dot');
        const cardWidth = 316; // 300px card + 16px gap
        const page = Math.round(t.scrollLeft / cardWidth);
        dots.forEach((d, i) => {
          d.classList.toggle('deal-carousel__dot--active', i === page);
        });
      },

      scrollBy(direction) {
        const t = this.$refs.track;
        if (!t) return;
        const cardWidth = 316;
        t.scrollBy({ left: direction * cardWidth * 2, behavior: 'smooth' });
      }
    };
  };
})();
