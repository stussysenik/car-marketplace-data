// Vanilla JS seam. Kept tiny — htmx handles server interactivity, Alpine handles
// client state. Only progressive-enhancement glue lives here.
(function () {
  // Re-initialize Alpine content swapped in by htmx.
  document.body.addEventListener('htmx:afterSwap', function (evt) {
    if (window.Alpine && typeof Alpine.initTree === 'function') {
      Alpine.initTree(evt.detail.target);
    }
  });
})();
