<script>
(() => {
    // Captura imediatamente o formulário pai no momento em que a tag é lida
    const form = document.currentScript ? document.currentScript.closest('form') : null;
    if (!form) return;

    let isDirty = false;
    const isAutofillEvent = (target) => {
        if (!target || typeof target.matches !== 'function') return false;
        return [':autofill', ':-webkit-autofill'].some((selector) => {
            try {
                return target.matches(selector);
            } catch {
                return false;
            }
        });
    };

    form.addEventListener('input', (e) => {
        if (isAutofillEvent(e.target)) return;
        isDirty = true;
    });

    form.addEventListener('change', (e) => {
        if (isAutofillEvent(e.target)) return;
        isDirty = true;
    });

    form.addEventListener('reset', () => isDirty = false);

    form.addEventListener('submit', (e) => {
        if (!e.defaultPrevented && form.checkValidity()) {
            isDirty = false;
        }
    });

    window.addEventListener('editor:dirty', () => isDirty = true);

    window.addEventListener('beforeunload', (e) => {
        if (isDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
})();
</script>
