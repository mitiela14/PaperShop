<script>
document.addEventListener('submit', function (e) {
  var form = e.target;
  if (!form || form.dataset.noLoading === 'true') return;
  var btn = form.querySelector('button[type="submit"], input[type="submit"]');
  if (!btn || btn.disabled) return;
  btn.disabled = true;
  btn.dataset.originalText = btn.textContent;
  if (btn.textContent && btn.textContent.trim().length > 0) {
    btn.textContent = 'Chargement...';
  }
  // Re-enable after a delay in case of client-side validation/navigation issues.
  setTimeout(function () {
    btn.disabled = false;
    if (btn.dataset.originalText) btn.textContent = btn.dataset.originalText;
  }, 4000);
}, true);
</script>
