@props(['title' => null, 'description' => null])

<div {{ $attributes->class('flex items-start justify-between gap-4 px-6') }}>
    <div class="grid gap-1">
        @if ($title)<h3 class="text-[15px] font-semibold leading-tight">{{ $title }}</h3>@endif
        @if ($description)<p class="text-sm text-muted-foreground">{{ $description }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="shrink-0">{{ $slot }}</div>
    @endif
</div>
