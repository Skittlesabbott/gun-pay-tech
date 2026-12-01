/* Phone menu: collapses the main navigation behind a "Menu" button on small screens.
   Without JavaScript the full menu simply stays visible. */
(function () {
  document.documentElement.classList.add('js-nav');
  function init() {
    var button = document.querySelector('.hdr-menu');
    var nav = document.getElementById('site-nav');
    if (!button || !nav) return;
    var label = button.querySelector('span');
    function setOpen(open) {
      nav.classList.toggle('is-open', open);
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (label) label.textContent = open ? 'Close' : 'Menu';
    }
    button.addEventListener('click', function () {
      setOpen(!nav.classList.contains('is-open'));
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) {
        setOpen(false);
        button.focus();
      }
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
