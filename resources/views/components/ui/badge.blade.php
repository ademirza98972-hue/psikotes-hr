@props(['variant' => 'default'])

@php
    $variants = [
        'default'     => 'border-transparent bg-primary text-primary-foreground',
        'secondary'   => 'border-transparent bg-secondary text-secondary-foreground',
        'destructive' => 'border-transparent bg-destructive text-white',
        'outline'     => 'border-border text-foreground',
        // Status: satu arti di semua halaman (token --color-status-* di app.css)
        'success'     => 'border-transparent bg-status-baik-bg text-status-baik',
        'info'        => 'border-transparent bg-status-info-bg text-status-info',
        'warning'     => 'border-transparent bg-status-perhatian-bg text-status-perhatian',
        'danger'      => 'border-transparent bg-status-masalah-bg text-status-masalah',
        'netral'      => 'border-transparent bg-status-netral-bg text-status-netral',
    ];
@endphp

<span {{ $attributes->class('inline-flex w-fit shrink-0 items-center justify-center gap-1 whitespace-nowrap rounded-full border px-2.5 py-0.5 text-xs font-semibold ' . $variants[$variant]) }}>{{ $slot }}</span>
