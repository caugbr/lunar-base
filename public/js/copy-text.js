if (!window.__copyTextInitialized) {
    window.__copyTextInitialized = true;

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.copy-text-btn');
        if (!button) {
            return;
        }

        const container = button.closest('.copy-text-box');
        const textToCopy = button.getAttribute('data-copy') || container?.querySelector('.copy-text-content')?.innerText?.trim();

        if (!textToCopy) {
            return;
        }

        const tooltip = button.querySelector('.copy-tooltip');

        navigator.clipboard.writeText(textToCopy).then(function () {
            button.classList.add('is-copied');
            if (tooltip) {
                tooltip.textContent = 'Copiado!';
            }

            clearTimeout(button._copyTimeout);
            button._copyTimeout = setTimeout(function () {
                button.classList.remove('is-copied');
                if (tooltip) {
                    tooltip.textContent = 'Copiar';
                }
            }, 2000);
        }).catch(function (error) {
            console.error('Erro ao copiar para o clipboard:', error);
        });
    });
}
