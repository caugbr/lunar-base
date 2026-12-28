@aware([
    'showErrors' => true
])

@props([
    'name',
    'label' => null,
    'options' => [],
    'value' => null,
    'placeholder' => '-- Selecione --',
    'emptyMessage' => 'Todas as opções selecionadas',
    'allowEmpty' => true,
    'disabled' => false,
    'required' => false,
    'help' => null,
    'showError' => true,
    'icon' => null
])

@php
    $dotName = str_replace(['[', ']'], ['.', ''], $name);
    $dotName = rtrim($dotName, '.');
    $id = $attributes->get('id', str_replace(['[', ']', '.'], ['_', '', '_'], $name));
    $hasError = $errors->has($dotName) || $errors->has($dotName . '.*');
    $shouldShowError = $showError ?? $showErrors;

    $inputName = str_ends_with($name, '[]') ? $name : $name . '[]';
    $isDisabled = $disabled || $attributes->has('disabled');

    $isList = is_array($options) && array_is_list($options);
    $normalizedOptions = [];
    foreach ($options as $key => $option) {
        if ($isList) {
            $normalizedOptions[$option] = $option;
        } else {
            $normalizedOptions[$key] = $option;
        }
    }

    $rawValues = old($dotName, $value ?? []);
    if ($rawValues instanceof \Illuminate\Support\Collection) {
        $rawValues = $rawValues->all();
    } elseif (!is_array($rawValues)) {
        $rawValues = ($rawValues !== null && $rawValues !== '') ? [$rawValues] : [];
    }
    $selectedValues = array_map('strval', $rawValues);

    $selectedOptions = [];
    $availableOptions = [];
    foreach ($normalizedOptions as $optValue => $optLabel) {
        $strValue = (string) $optValue;
        if (in_array($strValue, $selectedValues, true)) {
            $selectedOptions[$strValue] = $optLabel;
        } else {
            $availableOptions[$strValue] = $optLabel;
        }
    }
@endphp

<div
    class="form-field select-tags-field @if($isDisabled) is-disabled @endif"
    data-select-tags
    data-allow-empty="{{ $allowEmpty ? 'true' : 'false' }}"
>
    @if($label)
        <label for="{{ $id }}" class="form-label">
            @if($icon)
                <x-dynamic-component component="lucide-{{ $icon }}" class="lucid-icon" />
            @endif
            {{ $label }}
            @if($required)
                <span class="form-required">*</span>
            @endif
        </label>
    @endif

    <div class="select-tags-wrapper @if(!empty($selectedOptions)) has-tags @endif">
        {{-- Select real que mantém a ordem, validação required e envia os valores --}}
        <select
            name="{{ $inputName }}"
            multiple
            tabindex="-1"
            aria-hidden="true"
            @if($required) required @endif
            @if($isDisabled) disabled @endif
            data-select-tags-value
            {{ $attributes->except(['id', 'class', 'name', 'multiple', 'required', 'disabled'])->class(['select-tags-value']) }}
        >
            @foreach($normalizedOptions as $optValue => $optLabel)
                <option
                    value="{{ $optValue }}"
                    @if(array_key_exists((string) $optValue, $selectedOptions)) selected @endif
                >{{ $optLabel }}</option>
            @endforeach
        </select>

        {{-- Select nativo sobreposto pelo box para abrir o dropdown ao clicar --}}
        <select
            id="{{ $id }}"
            @if($isDisabled) disabled @endif
            data-select-tags-picker
            data-placeholder="{{ $placeholder }}"
            data-empty-message="{{ $emptyMessage }}"
            class="select-tags-picker"
        >
            <option value="" disabled selected>
                {{ empty($availableOptions) ? $emptyMessage : $placeholder }}
            </option>
            @foreach($availableOptions as $optValue => $optLabel)
                <option value="{{ $optValue }}">{{ $optLabel }}</option>
            @endforeach
        </select>

        {{-- Box visual com as tags --}}
        <div class="{{ trim('form-control select-tags-box ' . ($hasError ? 'is-invalid ' : '') . $attributes->get('class', '')) }}">
            <span class="select-tags-placeholder" data-select-tags-placeholder>
                {{ $placeholder }}
            </span>

            <div class="select-tags-list" data-select-tags-list>
                @foreach($selectedOptions as $optValue => $optLabel)
                    <span class="select-tag" data-select-tag data-value="{{ $optValue }}">
                        <span class="select-tag-label">{{ $optLabel }}</span>
                        <button
                            type="button"
                            class="select-tag-remove"
                            data-select-tag-remove
                            @if($isDisabled) disabled @endif
                            title="Remover {{ $optLabel }}"
                            aria-label="Remover {{ $optLabel }}"
                        >
                            <x-lucide-x class="lucid-icon" />
                        </button>
                    </span>
                @endforeach
            </div>

            <span class="select-tags-chevron" aria-hidden="true">
                <x-lucide-chevron-down class="lucid-icon" />
            </span>
        </div>
    </div>

    <template data-select-tag-template>
        <span class="select-tag" data-select-tag data-value="">
            <span class="select-tag-label"></span>
            <button
                type="button"
                class="select-tag-remove"
                data-select-tag-remove
                title=""
                aria-label=""
            >
                <x-lucide-x class="lucid-icon" />
            </button>
        </span>
    </template>

    @if($help)
        <small class="form-help">{{ $help }}</small>
    @endif

    @if($shouldShowError)
    @error($dotName)
        <small class="form-error">{{ $message }}</small>
    @else
        @error($dotName . '.*')
            <small class="form-error">{{ $message }}</small>
        @enderror
    @enderror
    @endif
</div>

@once
@push('styles')
<style>
.select-tags-wrapper {
    position: relative;
    width: 100%;
}

/* Select oculto para submissão e validação required */
.select-tags-value {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    pointer-events: none;
    z-index: 0;
}

/* Select nativo que recebe o clique e abre o dropdown */
.select-tags-picker {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 1;
}

/* Box visual sobreposto ao select */
.select-tags-box {
    position: relative;
    z-index: 2;
    pointer-events: none;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.375rem;
    min-height: 2.5rem;
    height: auto;
    padding: 0.375rem 2.25rem 0.375rem 0.625rem;
}

/* Realça o box quando o select recebe foco via clique ou Tab */
.select-tags-wrapper:focus-within .select-tags-box {
    outline: none;
    border-color: var(--primary-color, #3b82f6);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
}

.select-tags-placeholder {
    color: var(--text-muted, #6b7280);
    user-select: none;
}

.select-tags-wrapper.has-tags .select-tags-placeholder {
    display: none;
}

.select-tags-list {
    display: contents;
}

.select-tag {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.1875rem 0.375rem 0.1875rem 0.5rem;
    font-size: 0.75rem;
    color: var(--text-color, #1f2937);
    background-color: var(--bg-subtle, #f3f4f6);
    border: 1px solid var(--border-color, #d1d5db);
    border-radius: 0.25rem;
    max-width: 100%;
}

.select-tag-label {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* Apenas o X intercepta o clique; o restante da tag deixa o clique passar ao select */
.select-tag-remove {
    pointer-events: auto;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.125rem;
    border: none;
    background: transparent;
    color: var(--text-muted, #6b7280);
    border-radius: 0.1875rem;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
}

.select-tag-remove:hover:not(:disabled) {
    background-color: rgba(239, 68, 68, 0.12);
    color: var(--danger-color, #ef4444);
}

.select-tag-remove .lucid-icon {
    width: 0.875rem;
    height: 0.875rem;
}

.select-tags-chevron {
    position: absolute;
    right: 0.625rem;
    top: 50%;
    transform: translateY(-50%);
    display: inline-flex;
    align-items: center;
    color: var(--text-muted, #6b7280);
}

.select-tags-chevron .lucid-icon {
    width: 1rem;
    height: 1rem;
}

/* Estado desabilitado */
.select-tags-field.is-disabled .select-tags-picker {
    cursor: not-allowed;
}

.select-tags-field.is-disabled .select-tags-box {
    opacity: 0.65;
    background-color: var(--bg-disabled, #f9fafb);
}

.select-tags-field.is-disabled .select-tag-remove {
    pointer-events: none;
    opacity: 0.5;
}

/* Quando allowEmpty=false e há apenas 1 tag, oculta o botão de fechar */
.select-tags-field[data-allow-empty="false"] .select-tag:only-child {
    padding-right: 0.5rem;
}

.select-tags-field[data-allow-empty="false"] .select-tag:only-child .select-tag-remove {
    display: none;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-select-tags]').forEach(container => {
        const wrapper = container.querySelector('.select-tags-wrapper');
        const valueSelect = container.querySelector('[data-select-tags-value]');
        const picker = container.querySelector('[data-select-tags-picker]');
        const tagsList = container.querySelector('[data-select-tags-list]');
        const tagTemplate = container.querySelector('[data-select-tag-template]');

        if (!wrapper || !valueSelect || !picker || !tagsList || !tagTemplate) return;

        const placeholderText = picker.dataset.placeholder || '-- Selecione --';
        const emptyMessage = picker.dataset.emptyMessage || 'Todas as opções selecionadas';

        const createTagElement = (value, label) => {
            const fragment = tagTemplate.content.cloneNode(true);
            const tag = fragment.querySelector('[data-select-tag]');
            const labelEl = fragment.querySelector('.select-tag-label');
            const removeBtn = fragment.querySelector('[data-select-tag-remove]');

            tag.dataset.value = value;
            labelEl.textContent = label;
            removeBtn.disabled = picker.disabled;
            removeBtn.setAttribute('title', `Remover ${label}`);
            removeBtn.setAttribute('aria-label', `Remover ${label}`);

            return fragment;
        };

        const render = () => {
            tagsList.replaceChildren();
            const availableOptions = [];

            Array.from(valueSelect.options).forEach(opt => {
                if (opt.selected) {
                    tagsList.appendChild(createTagElement(opt.value, opt.textContent));
                } else {
                    availableOptions.push(opt);
                }
            });

            wrapper.classList.toggle('has-tags', tagsList.children.length > 0);

            picker.replaceChildren();

            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.disabled = true;
            defaultOption.selected = true;
            defaultOption.textContent = availableOptions.length === 0 ? emptyMessage : placeholderText;
            picker.appendChild(defaultOption);

            availableOptions.forEach(opt => {
                const clone = document.createElement('option');
                clone.value = opt.value;
                clone.textContent = opt.textContent;
                picker.appendChild(clone);
            });

            picker.selectedIndex = 0;
        };

        picker.addEventListener('change', () => {
            const selectedValue = picker.value;
            if (!selectedValue) return;

            const targetOption = Array.from(valueSelect.options).find(opt => opt.value === selectedValue);
            if (targetOption && !targetOption.selected) {
                targetOption.selected = true;
                render();
                valueSelect.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                picker.selectedIndex = 0;
            }
        });

        const allowEmpty = container.dataset.allowEmpty !== 'false';

        tagsList.addEventListener('click', (e) => {
            const removeBtn = e.target.closest('[data-select-tag-remove]');
            if (!removeBtn || picker.disabled) return;

            if (!allowEmpty && tagsList.children.length <= 1) return;

            const tag = removeBtn.closest('[data-select-tag]');
            if (!tag) return;

            const targetOption = Array.from(valueSelect.options).find(opt => opt.value === tag.dataset.value);
            if (targetOption && targetOption.selected) {
                targetOption.selected = false;
                render();
                valueSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });

        const parentForm = container.closest('form');
        if (parentForm) {
            parentForm.addEventListener('reset', () => {
                setTimeout(render, 0);
            });
        }
    });
});
</script>
@endpush
@endonce
