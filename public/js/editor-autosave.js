/**
 * Lunar Editor Local Autosave
 * Salva título e conteúdo (TipTap JSON/HTML ou TinyMCE legado) no localStorage
 * vinculados à URL atual, funcionando para Posts, Pages, Visual Snippets e plugins.
 */
window.EditorAutosave = (function () {
    const defaultConfig = {
        enabled: true,
        storagePrefix: 'lunar_editor_autosave:',
        debounceMs: 1200,
        maxAgeDays: 30,
        titleSelector: '[data-autosave-title], #title, input[name="title"], input[name="titulo"]',
        getKey: (form) => form?.dataset?.autosaveKey || window.location.pathname
    };

    const config = Object.assign({}, defaultConfig, window.EditorAutosaveConfig || {});

    if (!config.enabled) {
        return { clear: () => {}, clearAll: () => {} };
    }

    const instances = new Map(); // key -> controller

    // --- UTILITÁRIOS ---

    function getStorageKey(key) {
        return config.storagePrefix + key;
    }

    function normalizeHtml(html) {
        if (!html) return '';
        return String(html)
            .replace(/<br\s+class="ProseMirror-trailingBreak"\s*\/?>/gi, '')
            .replace(/<p>(\s|<br\s*\/?>)*<\/p>/gi, '')
            .trim();
    }

    function normalizeJson(jsonStr) {
        if (!jsonStr) return '';
        try {
            const parsed = typeof jsonStr === 'string' ? JSON.parse(jsonStr) : jsonStr;
            // Considera documento vazio (apenas 1 parágrafo vazio) equivalente a vazio
            if (
                parsed?.type === 'doc' &&
                Array.isArray(parsed.content) &&
                parsed.content.length === 1 &&
                parsed.content[0].type === 'paragraph' &&
                (!parsed.content[0].content || parsed.content[0].content.length === 0)
            ) {
                return '';
            }
            return JSON.stringify(parsed);
        } catch {
            return String(jsonStr).trim();
        }
    }

    function formatDateTime(timestamp) {
        const date = new Date(timestamp);
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        return `${day}/${month}/${year} às ${hours}:${minutes}`;
    }

    function readSaved(key) {
        try {
            const raw = localStorage.getItem(getStorageKey(key));
            if (!raw) return null;

            const parsed = JSON.parse(raw);
            if (!parsed || !parsed.savedAt) return null;

            const maxAgeMs = config.maxAgeDays * 24 * 60 * 60 * 1000;
            if (Date.now() - parsed.savedAt > maxAgeMs) {
                localStorage.removeItem(getStorageKey(key));
                return null;
            }

            return parsed;
        } catch {
            return null;
        }
    }

    function writeSaved(key, data) {
        try {
            localStorage.setItem(getStorageKey(key), JSON.stringify({
                title: data.title ?? '',
                content_json: data.content_json ?? '',
                content_html: data.content_html ?? '',
                editor_type: data.editor_type ?? 'tiptap',
                savedAt: Date.now()
            }));
            return true;
        } catch (e) {
            console.warn('[EditorAutosave] Erro ao gravar no localStorage:', e.message);
            return false;
        }
    }

    function clear(key) {
        const targetKey = key || config.getKey();
        localStorage.removeItem(getStorageKey(targetKey));
        const instance = instances.get(targetKey);
        if (instance) {
            instance.removeBanner();
        }
    }

    function clearAll() {
        Object.keys(localStorage).forEach(k => {
            if (k.startsWith(config.storagePrefix)) {
                localStorage.removeItem(k);
            }
        });
    }

    function cleanupExpired() {
        const maxAgeMs = config.maxAgeDays * 24 * 60 * 60 * 1000;
        Object.keys(localStorage).forEach(k => {
            if (!k.startsWith(config.storagePrefix)) return;
            try {
                const parsed = JSON.parse(localStorage.getItem(k));
                if (!parsed?.savedAt || (Date.now() - parsed.savedAt > maxAgeMs)) {
                    localStorage.removeItem(k);
                }
            } catch {
                localStorage.removeItem(k);
            }
        });
    }

    // --- ESTILOS DO BANNER ---

    function injectStyles() {
        if (document.getElementById('editor-autosave-styles')) return;
        const style = document.createElement('style');
        style.id = 'editor-autosave-styles';
        style.textContent = `
            .editor-autosave-banner {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 10px 14px;
                margin-bottom: 14px;
                background: #fffbeb;
                border: 1px solid #fde68a;
                border-radius: 6px;
                color: #92400e;
                font-size: 0.875rem;
                line-height: 1.4;
            }
            .editor-autosave-actions {
                display: flex;
                align-items: center;
                gap: 12px;
                flex-shrink: 0;
            }
            .editor-autosave-btn {
                background: none;
                border: none;
                padding: 0;
                font: inherit;
                font-weight: 600;
                cursor: pointer;
                text-decoration: underline;
            }
            .editor-autosave-btn--restore {
                color: #b45309;
            }
            .editor-autosave-btn--discard {
                color: #6b7280;
                font-weight: 500;
            }
            .editor-autosave-btn:hover {
                opacity: 0.8;
            }
        `;
        document.head.appendChild(style);
    }

    // --- CONTROLADOR DO FORMULÁRIO / EDITOR ---

    function getOrCreateController(wrapper) {
        const form = wrapper.closest('form');
        if (!form) return null;

        const key = config.getKey(form);
        if (instances.has(key)) {
            return instances.get(key);
        }

        const titleInput = form.querySelector(config.titleSelector);
        let debounceTimer = null;
        let bannerEl = null;
        let isRestoring = false;
        let baselineCaptured = false;
        let baselineSnapshot = '';
        let lastWrittenSnapshot = '';

        function getMode() {
            return wrapper.querySelector('#lunar-tiptap-app') ? 'tiptap' : 'tinymce';
        }

        function getTiptapEditor() {
            const pm = wrapper.querySelector('#lunar-tiptap-app .ProseMirror');
            return pm?.editor || null;
        }

        function getTinyMceEditor() {
            if (typeof window.tinymce === 'undefined') return null;
            return window.tinymce.get('tiny-editor') || window.tinymce.activeEditor || null;
        }

        function getTitle() {
            return titleInput ? titleInput.value : '';
        }

        function getData() {
            const mode = getMode();

            if (mode === 'tiptap') {
                const jsonInput = wrapper.querySelector('#lunar_content_json');
                const htmlInput = wrapper.querySelector('#lunar_content_html');
                const tiptap = getTiptapEditor();

                let jsonVal = jsonInput ? jsonInput.value : '';
                let htmlVal = htmlInput ? htmlInput.value : '';

                // Fallback direto na instância TipTap se ainda não sincronizou
                if (tiptap && !tiptap.isDestroyed) {
                    if (tiptap.isEmpty) {
                        jsonVal = '';
                        htmlVal = '';
                    } else {
                        if (!jsonVal) jsonVal = JSON.stringify(tiptap.getJSON());
                        if (!htmlVal) htmlVal = tiptap.getHTML();
                    }
                }

                return {
                    title: getTitle(),
                    content_json: jsonVal,
                    content_html: htmlVal,
                    editor_type: 'tiptap'
                };
            }

            // Modo legado TinyMCE
            const tiny = getTinyMceEditor();
            const textarea = wrapper.querySelector('textarea#content, textarea');
            const htmlVal = tiny && !tiny.isHidden() ? tiny.getContent() : (textarea ? textarea.value : '');

            return {
                title: getTitle(),
                content_json: '',
                content_html: htmlVal,
                editor_type: 'tinymce'
            };
        }

        function buildSnapshot(data = getData()) {
            return JSON.stringify({
                title: (data.title ?? '').trim(),
                json: normalizeJson(data.content_json),
                html: data.content_json ? '' : normalizeHtml(data.content_html)
            });
        }

        function setTitle(val) {
            if (!titleInput) return;
            titleInput.value = val ?? '';
            titleInput.dispatchEvent(new Event('input', { bubbles: true }));
            titleInput.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function restoreData(saved) {
            isRestoring = true;
            try {
                if (titleInput && typeof saved.title === 'string') {
                    setTitle(saved.title);
                }

                const mode = getMode();

                if (mode === 'tiptap') {
                    const tiptap = getTiptapEditor();
                    const jsonInput = wrapper.querySelector('#lunar_content_json');
                    const htmlInput = wrapper.querySelector('#lunar_content_html');

                    if (tiptap && !tiptap.isDestroyed) {
                        let restored = false;

                        if (saved.content_json) {
                            try {
                                const parsed = JSON.parse(saved.content_json);
                                tiptap.commands.setContent(parsed);
                                restored = true;
                            } catch (err) {
                                console.warn('[EditorAutosave] Fallback para HTML ao restaurar JSON:', err);
                            }
                        }

                        if (!restored) {
                            tiptap.commands.setContent(saved.content_html || '<p></p>');
                        }
                    } else {
                        // Caso raro antes da montagem do TipTap
                        if (jsonInput && saved.content_json) jsonInput.value = saved.content_json;
                        if (htmlInput && saved.content_html) htmlInput.value = saved.content_html;
                    }
                } else {
                    const tiny = getTinyMceEditor();
                    const textarea = wrapper.querySelector('textarea#content, textarea');
                    const html = saved.content_html || '';

                    if (tiny) {
                        tiny.setContent(html);
                    }
                    if (textarea) {
                        textarea.value = html;
                        textarea.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                }

                lastWrittenSnapshot = buildSnapshot();
                removeBanner();
            } finally {
                isRestoring = false;
            }
        }

        function saveNow() {
            if (isRestoring || !baselineCaptured) return;

            const data = getData();
            const currentSnapshot = buildSnapshot(data);

            if (currentSnapshot === baselineSnapshot || currentSnapshot === lastWrittenSnapshot) {
                return;
            }

            if (writeSaved(key, data)) {
                lastWrittenSnapshot = currentSnapshot;
            }
        }

        function scheduleSave() {
            if (isRestoring) return;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(saveNow, config.debounceMs);
        }

        function removeBanner() {
            if (bannerEl && bannerEl.parentNode) {
                bannerEl.parentNode.removeChild(bannerEl);
                bannerEl = null;
            }
        }

        function showRestoreBanner(saved) {
            removeBanner();
            injectStyles();

            bannerEl = document.createElement('div');
            bannerEl.className = 'editor-autosave-banner';
            bannerEl.setAttribute('role', 'status');

            const textSpan = document.createElement('span');
            textSpan.textContent = `Há uma versão salva em ${formatDateTime(saved.savedAt)}`;

            const actionsDiv = document.createElement('div');
            actionsDiv.className = 'editor-autosave-actions';

            const restoreBtn = document.createElement('button');
            restoreBtn.type = 'button';
            restoreBtn.className = 'editor-autosave-btn editor-autosave-btn--restore';
            restoreBtn.textContent = 'Restaurar';
            restoreBtn.addEventListener('click', () => restoreData(saved));

            const discardBtn = document.createElement('button');
            discardBtn.type = 'button';
            discardBtn.className = 'editor-autosave-btn editor-autosave-btn--discard';
            discardBtn.textContent = 'Descartar';
            discardBtn.addEventListener('click', () => clear(key));

            actionsDiv.appendChild(restoreBtn);
            actionsDiv.appendChild(discardBtn);
            bannerEl.appendChild(textSpan);
            bannerEl.appendChild(actionsDiv);

            const target = document.querySelector('.aside-column .edit-box:first-child article') || form;

            target.insertBefore(bannerEl, target.firstChild);
        }

        function checkForSavedDraft() {
            const saved = readSaved(key);
            if (!saved) return;

            const savedSnapshot = buildSnapshot(saved);
            const currentSnapshot = buildSnapshot();

            // Se o banco já possui exatamente o mesmo conteúdo salvo localmente, limpa silenciosamente
            if (savedSnapshot === currentSnapshot) {
                clear(key);
                return;
            }

            const hasMeaningfulData =
                Boolean(saved.title?.trim()) ||
                Boolean(normalizeJson(saved.content_json)) ||
                Boolean(normalizeHtml(saved.content_html));

            if (hasMeaningfulData) {
                showRestoreBanner(saved);
            }
        }

        function captureBaselineAndCheck() {
            // Aguarda um pequeno tick após o mount para o onCreate do TipTap preencher os inputs
            setTimeout(() => {
                baselineSnapshot = buildSnapshot();
                lastWrittenSnapshot = baselineSnapshot;
                baselineCaptured = true;
                checkForSavedDraft();
            }, 60);
        }

        // --- LISTENERS ---

        if (titleInput) {
            titleInput.addEventListener('input', scheduleSave);
        }

        // O tiptap-editor.js já dispara 'editor:dirty' no window a cada update (após atualizar os inputs)
        window.addEventListener('editor:dirty', scheduleSave);

        // Suporte ao TinyMCE legado
        function attachTinyMceListeners() {
            const tiny = getTinyMceEditor();
            if (tiny && !tiny.__autosaveBound) {
                tiny.__autosaveBound = true;
                tiny.on('input change keyup NodeChange', scheduleSave);
                captureBaselineAndCheck();
                return true;
            }
            return false;
        }

        window.addEventListener('beforeunload', () => {
            if (debounceTimer) {
                clearTimeout(debounceTimer);
                saveNow();
            }
        });

        const controller = {
            key,
            removeBanner,
            onTiptapMounted() {
                // Se já estávamos no meio de uma migração (convertToTiptap), não sobrescreve o baseline
                if (!baselineCaptured) {
                    captureBaselineAndCheck();
                } else {
                    scheduleSave();
                }
            },
            onTinyMceReady() {
                if (!attachTinyMceListeners() && !baselineCaptured) {
                    captureBaselineAndCheck();
                }
            }
        };

        instances.set(key, controller);
        return controller;
    }

    // --- BOOT & OBSERVAÇÃO DO EDITOR ---

    function boot() {
        cleanupExpired();

        const clearFlag = document.querySelector('[data-autosave-clear]');
        if (clearFlag) {
            const keyToClear = clearFlag.getAttribute('data-autosave-clear') || config.getKey();
            clear(keyToClear);
        }

        const wrapper = document.querySelector('.lunar-editor-wrapper');
        if (!wrapper) return;

        const ctrl = getOrCreateController(wrapper);
        if (!ctrl) return;

        // Se o TipTap já estiver montado
        if (wrapper.querySelector('#lunar-tiptap-app .ProseMirror')) {
            ctrl.onTiptapMounted();
        } else if (wrapper.querySelector('#tiny-editor')) {
            // TinyMCE pode inicializar logo após DOMContentLoaded
            if (!ctrl.onTinyMceReady()) {
                window.addEventListener('load', () => ctrl.onTinyMceReady(), { once: true });
            }
        }

        // Observa a montagem do .ProseMirror (no window.load ou após convertToTiptap)
        const observer = new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                for (const node of mutation.addedNodes) {
                    if (node.nodeType !== 1) continue;
                    const pm = node.matches?.('.ProseMirror')
                        ? node
                        : node.querySelector?.('.ProseMirror');

                    if (pm && wrapper.contains(pm)) {
                        ctrl.onTiptapMounted();
                        return;
                    }
                }
            }
        });

        observer.observe(wrapper, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    return {
        clear,
        clearAll
    };
})();
