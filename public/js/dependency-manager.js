
/**
 * DependencyManager
 *
 * Gerencia a habilitação/exibição condicional de campos (ex: config/settings.php)
 * a partir do atributo `data-depends-on` contendo uma regra serializada em JSON.
 *
 * Funcionamento:
 * - Localiza todos os elementos com `[data-depends-on]` no DOM.
 * - Identifica o campo filho e os campos pais pelo atributo `name` (ignorando inputs `hidden`
 *   e removendo sufixo `[]`). Busca o container pai em `.form-group` ou `.form-field`.
 * - Escuta eventos `change` nos campos pais (sem duplicar listeners via `boundParents`),
 *   incluindo cliques em `.switch-track` (com `requestAnimationFrame`) para switches customizados.
 * - Alterna a classe CSS `.field-disabled` no container do campo dependente conforme o resultado
 *   (não usa o atributo HTML `disabled`, preservando o layout/envio conforme estilizado no CSS).
 * - Expõe a instância em `window.depManager` no `DOMContentLoaded` (útil caso outro script altere
 *   valores programaticamente e precise chamar `window.depManager.evaluateAll()`).
 *
 * Formatos aceitos em `depends_on` (PHP -> JSON):
 *
 * 1. String simples (verifica se o campo pai tem valor truthy):
 *    'depends_on' => '2fa_enabled'
 *
 * 2. Regra única:
 *    'depends_on' => [
 *        'field'    => '2fa_enabled',
 *        'operator' => '===',
 *        'value'    => true,
 *    ]
 *
 * 3. Lista de regras (AND implícito - todas precisam ser verdadeiras):
 *    'depends_on' => [
 *        ['field' => '2fa_enabled',  'operator' => '===', 'value' => true],
 *        ['field' => '2fa_required', 'operator' => '===', 'value' => true],
 *    ]
 *
 * 4. Objeto com `rules` e `relation` ('AND' ou 'OR' — padrão 'AND'):
 *    IMPORTANTE: no PHP, sempre agrupe as condições dentro de `'rules' => [...]` ao usar `'relation'`,
 *    pois misturar chaves numéricas com `'relation'` no mesmo array gera um objeto JSON sem `Array.isArray`.
 *    'depends_on' => [
 *        'relation' => 'OR',
 *        'rules'    => [
 *            ['field' => 'provider', 'operator' => '===', 'value' => 'smtp'],
 *            ['field' => 'provider', 'operator' => '===', 'value' => 'mailgun'],
 *        ],
 *    ]
 *
 *    Também suporta aninhamento recursivo (ex: um bloco `OR` dentro de um array `AND`).
 *
 * Operadores suportados:
 * - '==', '===', '!=', '!==', '>', '<' (fallback: `Boolean(actual)`).
 * - Quando `actual` ou `expected` for booleano, valores como `true`, `'true'`, `'1'`, `1`, `'on'`
 *   são normalizados para `true`, e `false`, `'false'`, `'0'`, `0`, `''`, `null`, `undefined` para `false`
 *   (respeitando negação com `'!='` e `'!=='`).
 * - Em `<select>`, valores `'true'`/`'1'`/`'on'` e `'false'`/`'0'`/`''` também são convertidos para booleanos.
 */

class DependencyManager {
    constructor() {
        this.dependents = [];
        this.boundParents = new Set();
    }

    init() {
        const elements = document.querySelectorAll('[data-depends-on]');
        if (!elements.length) return;

        elements.forEach(el => {
            try {
                const rule = JSON.parse(el.dataset.dependsOn);
                const childKey = this.findFieldKey(el);
                if (!childKey) return;

                this.dependents.push({ element: el, childKey, rule });

                this.extractParents(rule).forEach(parentKey => {
                    this.bindParent(parentKey);
                });
            } catch (e) {
                console.error('Erro ao processar dependência:', el.dataset.dependsOn, e);
            }
        });

        this.evaluateAll();
    }

    findFieldKey(groupEl) {
        const input = groupEl.querySelector('input[name]:not([type="hidden"]), select[name], textarea[name]');
        return input?.name?.replace(/\[\]$/, '');
    }

    findGroup(key) {
        const checkbox = document.querySelector(`[name="${key}"][type="checkbox"]`);
        if (checkbox) return checkbox.closest('.form-group, .form-field');

        const el = document.querySelector(`[name="${key}"]`)
                || document.querySelector(`[name="${key}[]"]`);
        return el?.closest('.form-group, .form-field');
    }

    bindParent(parentKey) {
        if (this.boundParents.has(parentKey)) return;

        const group = this.findGroup(parentKey);
        if (!group) return;

        const inputs = group.querySelectorAll(
            `input[name="${parentKey}"]:not([type="hidden"]), select[name="${parentKey}"], textarea[name="${parentKey}"]`
        );

        if (!inputs.length) return;

        this.boundParents.add(parentKey);

        inputs.forEach(input => {
            input.addEventListener('change', () => this.evaluateAll());
        });

        const switchTrack = group.querySelector('.switch-track');
        if (switchTrack) {
            switchTrack.addEventListener('click', () => {
                requestAnimationFrame(() => this.evaluateAll());
            });
        }
    }

    extractParents(rule) {
        if (typeof rule === 'string') return [rule];

        if (Array.isArray(rule)) {
            return rule.flatMap(subRule => this.extractParents(subRule));
        }

        if (rule && Array.isArray(rule.rules)) {
            return rule.rules.flatMap(subRule => this.extractParents(subRule));
        }

        if (rule && rule.field) return [rule.field];

        return [];
    }

    evaluateAll() {
        this.dependents.forEach(({ element, rule }) => {
            const enabled = this.evaluate(rule);
            this.setState(element, enabled);
        });
    }

    evaluate(rule) {
        if (typeof rule === 'string') {
            return this.isTruthy(rule);
        }

        // Array de regras: AND (todas precisam ser verdadeiras)
        if (Array.isArray(rule)) {
            return rule.every(subRule => this.evaluate(subRule));
        }

        // Objeto com relation ('AND' | 'OR') e rules: [...]
        if (rule && Array.isArray(rule.rules)) {
            const relation = (rule.relation || 'AND').toUpperCase();
            return relation === 'OR'
                ? rule.rules.some(subRule => this.evaluate(subRule))
                : rule.rules.every(subRule => this.evaluate(subRule));
        }

        // Regra simples: { field, operator, value }
        if (rule && rule.field && rule.operator && 'value' in rule) {
            const actual = this.getValue(rule.field);
            return this.compare(actual, rule.operator, rule.value);
        }

        return true;
    }

    getValue(key) {
        const checkbox = document.querySelector(`[name="${key}"][type="checkbox"]`);
        if (checkbox) return checkbox.checked;

        const radio = document.querySelector(`[name="${key}"][type="radio"]:checked`);
        if (radio) return radio.value;

        const el = document.querySelector(`[name="${key}"]`)
                || document.querySelector(`[name="${key}[]"]`);

        if (!el) return null;

        if (el.tagName === 'SELECT') {
            const val = el.value;
            if (val === 'true' || val === '1' || val === 'on') return true;
            if (val === 'false' || val === '0' || val === '') return false;
            return val;
        }

        return el.value;
    }

    isTruthy(key) {
        const v = this.getValue(key);
        if (typeof v === 'boolean') return v;
        if (typeof v === 'number') return v !== 0;
        return v !== '' && v !== null && v !== undefined && v !== false;
    }

    compare(actual, op, expected) {
        const toBool = (v) => {
            if (v === true || v === 'true' || v === '1' || v === 1 || v === 'on') return true;
            if (v === false || v === 'false' || v === '0' || v === 0 || v === '' || v === null || v === undefined) return false;
            return v;
        };

        if (typeof expected === 'boolean' || typeof actual === 'boolean') {
            const isEqual = toBool(actual) === toBool(expected);
            return (op === '!=' || op === '!==') ? !isEqual : isEqual;
        }

        switch (op) {
            case '==': return actual == expected;
            case '===': return actual === expected;
            case '!=': return actual != expected;
            case '!==': return actual !== expected;
            case '>': return actual > expected;
            case '<': return actual < expected;
            default: return Boolean(actual);
        }
    }

    setState(groupEl, enabled) {
        groupEl.classList.toggle('field-disabled', !enabled);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelectorAll('[data-depends-on]').length > 0) {
        window.depManager = new DependencyManager();
        window.depManager.init();
    }
});
