@extends('admin.layout')

@section('header_title', $config['title'])
@section('header_subtitle', $config['subtitle'])

@section('content')
@php
    $columns = max(1, (int) ($config['columns'] ?? 12));
    $breakpoints = $config['breakpoints'] ?? [];
    krsort($breakpoints, SORT_NUMERIC);
@endphp

<link rel="stylesheet" href="{{ asset('css/admin/dashboard-boxes.css') }}">

<style>
    .dashboard-container {
        container-type: inline-size;
    }

    .dashboard-grid {
        display: grid;
        --dash-cols: {{ $columns }};
        --min-span: 1;
        grid-template-columns: repeat(var(--dash-cols), minmax(0, 1fr));
        gap: 20px;
    }

    .dashboard-grid > * {
        min-width: 0;
        grid-column: span clamp(var(--min-span), var(--box-span, 1), var(--dash-cols));
    }

    @foreach($breakpoints as $maxWidth => $bp)
    @php
        $bpCols    = is_array($bp) ? max(1, (int) ($bp['columns'] ?? $columns)) : max(1, (int) $bp);
        $bpMinSpan = is_array($bp) ? max(1, (int) ($bp['min_span'] ?? 1)) : 1;
    @endphp
    @container (max-width: {{ (int) $maxWidth }}px) {
        .dashboard-grid {
            --dash-cols: {{ $bpCols }};
            --min-span: {{ $bpMinSpan }};
        }
        @if($bpCols === 1)
        .dashboard-grid > * {
            grid-column: 1 / -1 !important;
        }
        @endif
    }
    @endforeach
</style>

<div class="admin-card">
    <div class="admin-card-header">
        <h2>
            <x-dynamic-component component="lucide-{{ $config['icon'] ?? 'layout-dashboard' }}" class="lucid-icon" />
            {{ $config['cardTitle'] }}
        </h2>
    </div>

    <div class="dashboard-container">
        <div class="dashboard-grid">
            @foreach($boxes as $box)
                {!! \App\Support\Dashboard::render($box['id']) !!}
            @endforeach
        </div>
    </div>
</div>
@endsection
