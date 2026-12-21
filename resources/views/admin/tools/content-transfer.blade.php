@extends('admin.layout')

@section('header_title', 'Transferência de Conteúdo')
@section('header_subtitle', 'Mova posts, páginas, mídias e taxonomias entre sites')

@section('content')
<div class="wrapper-grid">

    {{-- BLOCO DE EXPORTAÇÃO --}}
    <div class="admin-card">
        <div class="admin-card-header">
            <h2><x-lucide-file-up class="lucid-icon" /> Exportar Dados</h2>
        </div>

        <form method="POST" id="export-form" action="{{ route('admin.tools.content-transfer.export') }}">
            @csrf
            <p class="admin-text-muted">
                Selecione os conteúdos que deseja baixar em um pacote <code>.zip</code> (inclui as imagens referenciadas):
            </p>

            <div class="checks">
                <label class="checkbox-label">
                    <input type="checkbox" name="export_types[]" id="tax-checkbox" value="taxonomies" checked>
                    <span><strong>Taxonomias e Termos</strong> (Categorias, Tags, etc.)</span>
                </label>

                @foreach($types as $key => $label)
                    <label class="checkbox-label">
                        <input type="checkbox" name="export_types[]" value="{{ $key }}" checked>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>

            <div class="buttons">
                <button type="submit" class="admin-btn admin-btn-primary">
                    <x-lucide-download class="lucid-icon" /> Gerar Pacote de Exportação
                </button>
            </div>
        </form>
    </div>

    {{-- BLOCO DE IMPORTAÇÃO --}}
    <div class="admin-card">
        <div class="admin-card-header">
            <h2><x-lucide-file-down class="lucid-icon" /> Importar Dados</h2>
        </div>

        <form method="POST" action="{{ route('admin.tools.content-transfer.import') }}" enctype="multipart/form-data" data-confirm="ATENÇÃO: A importação pode alterar dados existentes. Deseja continuar?">
            @csrf
            <p class="admin-text-muted">Selecione um arquivo <code>.zip</code> (ou <code>.json</code> legado) de exportação do Lunar Base para processar:</p>

            <div class="form-group">
                {{-- <x-upload-area name="import_file" id="import_file" accept=".zip,.json" required="true" label="Arquivo de Exportação (.zip ou .json)" /> --}}
                <x-form.upload name="import_file" id="import_file" accept=".zip,.json" required="true" label="Arquivo de Exportação (.zip ou .json)" />
            </div>

            <div class="form-group">
                <label><strong>Estratégia para duplicatas (slugs iguais):</strong></label>
                <div>
                    <label>
                        <input type="radio" name="strategy" value="skip" checked>
                        <span>Ignorar (Não importar se o slug já existir)</span>
                    </label>
                    <label>
                        <input type="radio" name="strategy" value="overwrite">
                        <span>Sobrescrever (Atualizar conteúdo existente)</span>
                    </label>
                    <label>
                        <input type="radio" name="strategy" value="draft">
                        <span>Importar como Novo Rascunho (Renomeia o slug)</span>
                    </label>
                </div>
            </div>

            <div class="buttons">
                <button type="submit" class="admin-btn admin-btn-primary">
                    <x-lucide-upload class="lucid-icon" /> Iniciar Importação
                </button>
            </div>
        </form>
    </div>

</div>
@endsection

@push('styles')
<style>
    .wrapper-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 2rem;
    }
    .checks {
        display: flex;
        flex-direction: column;
        gap: 0.8rem;
        margin-bottom: 2rem;
    }
    .checkbox-label {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }
    p.admin-text-muted {
        margin-bottom: 1.5rem;
    }
</style>
@endpush

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const taxCheck = document.getElementById('tax-checkbox');
        const form = document.getElementById('export-form');
        taxCheck.addEventListener('input', () => {
            if (!taxCheck.checked) {
                form.dataset.confirm = 'Para as taxonomias usadas nas publicações exportadas não se perderem, marque também "Taxonomias e Termos".';
            } else {
                form.removeAttribute('data-confirm');
            }
        });
    });
</script>
@endpush
