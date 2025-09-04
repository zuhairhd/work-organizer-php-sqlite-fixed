// Safe tab initializer with fallback
(function () {
  function ready(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else { fn(); }
  }

  ready(function () {
    const tabButtons = Array.from(document.querySelectorAll('.tabbar button'));
    const sections = Array.from(document.querySelectorAll('.section'));
    if (!tabButtons.length || !sections.length) return;

    function show(id) {
      sections.forEach(s => s.classList.toggle('active', s.id === id));
      tabButtons.forEach(b => b.classList.toggle('active', b.dataset.target === id));
      if (id) history.replaceState(null, '', '#' + id);
    }

    tabButtons.forEach(btn => {
      btn.addEventListener('click', () => show(btn.dataset.target));
    });

    const fromHash = location.hash ? location.hash.slice(1) : null;
    const target = (fromHash && document.getElementById(fromHash)) ? fromHash :
                   (sections.find(s => s.classList.contains('active'))?.id || sections[0]?.id);
    if (target) show(target);

    // Ajax submit helper
    document.querySelectorAll('form[data-ajax]').forEach(form => {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        const res = await fetch('actions.php', { method:'POST', body: fd });
        await res.text(); // ignore body; we reload section simply
        location.reload();
      });
    });
  });
})();
