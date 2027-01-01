@props(['x', 'y', 'width', 'depth', 'height', 'label' => null, 'icon' => null])
<div {{ $attributes->merge(['class' => 'solid', 'style' => "--x: {$x}em; --y: {$y}em; --w: {$width}em; --d: {$depth}em; --h: {$height}em"]) }}>
    <div class="solid-south">@if ($label)<span>{{ $label }}</span>@endif</div>
    <div class="solid-east"></div>
    <div class="solid-top">@if ($icon)<x-icon :name="$icon" class="size-[3em]" />@endif</div>
</div>
