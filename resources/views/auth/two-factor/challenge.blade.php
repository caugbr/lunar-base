@extends('auth.layout')

@section('title', 'Verificação')
@section('icon', 'shield-check')
@section('heading', 'Verificação')

{{-- Injeta a classe interim no body APENAS se a requisição pedir --}}
@if(request()->filled('interim'))
    @section('body_class', 'interim')
@endif

@section('content')
    @if(request()->filled('interim'))
        <div class="interim-notice" style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px; border-radius: 6px; margin-bottom: 16px;">
            <strong>Sua sessão expirou por inatividade.</strong><br>
            Digite o código de verificação para continuar de onde parou.
        </div>
    @endif

    <x-form
        method="POST"
        action="{{ url('/two-factor/challenge') }}"
        target="{{ request()->filled('interim') ? '_self' : '_top' }}"
    >
        {{-- @csrf --}}

        @if(request()->filled('interim'))
            <input type="hidden" name="interim" value="1">
        @endif

        <x-form.text
            type="text"
            name="code"
            id="code"
            label="Código do aplicativo"
            autocomplete="one-time-code"
            :show-error="false"
            required
            autofocus
        />

        {{-- <div class="form-group">
            <label for="code">
                <x-lucide-smartphone class="lucid-icon" /> Código do aplicativo
            </label>
            <input
                type="text"
                name="code"
                id="code"
                maxlength="6"
                inputmode="numeric"
                pattern="[0-9]*"
                required
                autofocus
                autocomplete="one-time-code"
            >
        </div> --}}

        {{-- <button type="submit">
            <x-lucide-arrow-right class="lucid-icon" />
            Verificar
        </button> --}}

        <x-form.button type="submit" icon="arrow-right" class="auth-submit-btn">
            Verificar
        </x-form.button>
    </x-form>

    <div class="info">
        Abra seu aplicativo autenticador e digite o código
    </div>

    <form method="POST" action="{{ route('two-factor.send-email') }}" id="by-mail" target="_self">
        @csrf
        @if(request()->filled('interim'))
            <input type="hidden" name="interim" value="1">
        @endif
        <button type="submit">
            <x-lucide-mail class="lucid-icon" />
            Enviar código por e-mail
        </button>
    </form>
@endsection
