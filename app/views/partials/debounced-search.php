<script>
(() => {
    document.querySelectorAll('input[data-search-debounce]').forEach((input) => {
        const form = input.form;
        if (!form) {
            return;
        }

        let timeoutId;
        input.addEventListener('input', () => {
            window.clearTimeout(timeoutId);
            timeoutId = window.setTimeout(() => form.requestSubmit(), 400);
        });
        form.addEventListener('submit', () => window.clearTimeout(timeoutId));
    });
})();
</script>
