// Preservar parametros de busca ao navegar
(function() {
    const path = window.location.pathname;
    const key  = `filters_${path.replace(/\//g, '_')}`;

    // Lê params atuais e filtra em um NOVO URLSearchParams
    const rawParams = new URLSearchParams(window.location.search);
    const params = new URLSearchParams();

    for (let [k, v] of rawParams) {
        if (v && k !== 'page') {
            params.append(k, v);
        }
    }

    if (rawParams.toString() && !params.toString()) {
        localStorage.removeItem(key);
        return;
    }

    if (params.toString()) {
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('.admin-filters');
            if (!form) return;

            // Ignora inputs hidden (ex: view_mode, _token, etc.)
            const elems = form.querySelectorAll('input:not([type="hidden"]), select, textarea');
            const names = Array.from(elems).map(el => el.name).filter(Boolean);

            const newParams = new URLSearchParams();
            params.forEach((value, paramKey) => {
                if (names.includes(paramKey)) {
                    newParams.append(paramKey, value);
                }
            });

            // Só marca como buscado e salva se houver algum filtro real do formulário
            if (newParams.toString()) {
                form.classList.add('searched');
                localStorage.setItem(key, newParams.toString());
            } else {
                localStorage.removeItem(key);
            }
        });
    } else if (localStorage.getItem(key)) {
        window.location.search = localStorage.getItem(key);
        return;
    }

    document.addEventListener('click', function(e) {
        if (e.target.closest('.admin-filter-actions a')) {
            localStorage.removeItem(key);
        }
    });
})();
