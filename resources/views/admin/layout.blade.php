@php $path = ['path' => request()->path()]; @endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - {{ setting('general.site_name') }}</title>

    <x-hook name="admin.head" :params="$path" desc="Dentro do HEAD da admin" />

    @php
    $skin = config('admin.skin');
    $varsFile = $skin === 'default' ? 'css/admin/vars.css' : "css/admin/skins/vars-{$skin}.css";
    @endphp
    <link rel="stylesheet" href="{{ asset($varsFile) }}">
    <link rel="stylesheet" href="{{ asset('css/admin/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/dialog.css') }}">

    <script defer src="{{ asset('js/alpine.min.js') }}"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>

    <script src="{{ asset('js/dialog.js') }}"></script>
    <script src="{{ asset('js/admin.js') }}"></script>

    @if(setting('navigation.save_search_params'))
    <script src="{{ asset('js/preserve-search.js') }}"></script>
    @endif

    <x-hook name="admin.favicon" desc="Permite substituir o favicon">
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    </x-hook>

    <meta name="robots" content="noindex, nofollow">

    @headerAssets
    @stack('styles')

    {!! rolesBadgeStyles() !!}
</head>
<body data-theme="{{ setting('general.admin_theme', 'light') }}">
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <button class="admin-menu-toggle" id="menuToggle">
            <span></span> <span></span> <span></span>
        </button>
        <aside class="admin-sidebar">
            <div class="admin-sidebar-header">
                @php
                    $ftitle = setting('general.site_name');
                    $title = config('admin.menuTitle', $ftitle);
                    $subTitle = config('admin.menuSubtitle', 'Painel Administrativo');
                @endphp
                <h2>
                    <a href="{{ route('home') }}">{{ $title }}</a>
                </h2>
                <p>{{ $subTitle }}</p>

                <x-hook name="admin.menu_header" desc="No header do menu" />
            </div>

            <x-hook name="admin.before_menu" :params="$path" desc="Antes do menu" />
            <x-render name="admin_menu" />
            <x-hook name="admin.after_menu" :params="$path" desc="Depois do menu" />


        </aside>

        <!-- Conteúdo Principal -->
        <main class="admin-main">
            <div class="admin-header">
                <div class="admin-header-title">
                    <h1>@yield('header_title', 'Dashboard')</h1>
                    <p>@yield('header_subtitle', 'Bem-vindo ao painel de controle')</p>
                </div>
                <div class="admin-header-user">
                    <x-hook name="admin.header_user_start" :params="['user' => auth()->user()]" desc="Header, no início do menu de usuário" />
                    @php
                        // Permite filtrar o link para o perfil
                        $href = applyFilters('profile_link', route('admin.profile.edit'));
                    @endphp
                    <a href="{{ $href }}">
                        <x-hook name="admin.header_user_avatar" :params="['user' => auth()->user()]" desc="Substitui o avatar do usuário">
                            <x-lucide-user-pen class="lucid-icon" style="vertical-align: baseline; display: inline-block;" />
                        </x-hook>
                        {{ auth()->user()->name }}
                    </a>
                    <form method="POST" action="{{ route('logout') }}" style="display: inline;">
                        @csrf
                        <button type="submit" class="admin-btn admin-btn-secondary" style="padding: 6px 12px;">
                            <x-lucide-log-out class="lucid-icon" /> Sair
                        </button>
                    </form>
                    <x-admin-help />
                    <x-hook name="admin.header_user_end" :params="['user' => auth()->user()]" desc="Header, no final do menu de usuário" />
                </div>
            </div>

            <div class="admin-content">
                <x-hook name="admin.admin_notifications" desc="Substitui as notificações na admin">
                    <x-admin-alert />
                </x-hook>

                @yield('content')

                <x-hook name="admin.after_content" :params="$path" desc="Depois do conteúdo da admin" />
            </div>

            <div class="admin-footer">
                <div class="left">
                    {!! setting('general.admin_footer_text', '') !!}
                </div>
                <div class="right">
                    <div class="system-assign">
                        <a target="_blank" href="{{ config('app.author_link') }}">
                            {{ config('app.author') }}
                        </a>
                        &nbsp;|&nbsp;
                        <a target="_blank" href="{{ config('app.git_link') }}" title="GitHub">
                            {{ config('app.name') }}
                            {{ config('app.version') }}
                        </a>
                        <x-system-update-badge />
                    </div>
                </div>
            </div>
        </main>
    </div>
    @footerAssets
    @stack('scripts')
    @if(setting('navigation.use_toggle_menu', false))
    <script src="{{ asset('js/toggle-menu.js') }}"></script>
    @endif
    <x-hook name="admin.after_all" :params="$path" desc="Final do elemento BODY na admin" />
    @php
        $position = setting('navigation.toast_position', 'top-right');
        $delay = setting('navigation.toast_delay', 5000);
    @endphp
    <x-toast :position="$position" :delay="$delay" />

    {{-- Janela de Reautenticação (Interim Login) --}}
    <style>
        #heartbeat-auth-overlay {
            opacity: 0;
            pointer-events: none;
            transition: opacity 250ms ease-in 0s;
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 999999;
            overflow: hidden;
        }
        #heartbeat-auth-overlay.visible {
            opacity: 1;
            pointer-events: all;
        }
    </style>
    <div id="heartbeat-auth-overlay">
        <iframe
            id="interim-login-frame"
            src="about:blank"
            style="width: 100%; height: 100%; border: none; display: block; background-color: transparent;"
            allowtransparency="true"
        >
        </iframe>
    </div>
    <script src="{{ asset('js/heartbeat.js') }}"></script>

    {{-- Content Lock --}}
    @php
        $lockData = null;
        if (request()->routeIs('admin.posts.edit')) {
            $lockData = ['type' => 'post', 'id' => $post->id];
        } elseif (request()->routeIs('admin.pages.edit')) {
            $lockData = ['type' => 'page', 'id' => $page->id];
        }
    @endphp

    @if($lockData)
        @include('admin.partials.content-lock-modal', ['lockData' => $lockData])
    @endif
</body>
</html>
