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
            icon="smartphone"
            required
            autofocus
        />

        <x-form.button type="submit" icon="arrow-right" class="auth-submit-btn">
            Verificar
        </x-form.button>
    </x-form>

    <div class="info">
        Abra seu aplicativo autenticador e digite o código, ou...
    </div>

    <x-form method="POST" action="{{ route('two-factor.send-email') }}" id="by-mail" target="_self">
        @csrf
        @if(request()->filled('interim'))
            <input type="hidden" name="interim" value="1">
        @endif
        <x-form.button type="submit" icon="mail">
            Enviar código por e-mail
        </x-form.button>
    </x-form>
@endsection
