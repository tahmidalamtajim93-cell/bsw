document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
  b.addEventListener('click', function () {
    var el = document.documentElement, t = el.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
    el.setAttribute('data-bs-theme', t);
    try { localStorage.setItem('bsw-theme', t); } catch (e) {}
  });
});
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
});
document.querySelectorAll('[data-print]').forEach(function (b) { b.addEventListener('click', function () { print(); }); });
var cd = document.querySelector('.countdown');
if (cd) {
  var target = new Date(cd.dataset.target).getTime();
  var tick = function () {
    var s = Math.max(0, Math.floor((target - Date.now()) / 1000));
    var v = { d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60 };
    Object.keys(v).forEach(function (k) { cd.querySelector('[data-u="' + k + '"]').textContent = v[k]; });
  };
  tick(); setInterval(tick, 1000);
}
