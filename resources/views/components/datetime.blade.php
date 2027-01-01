@props(['value', 'format' => 'j M Y, H:i'])
@if ($value)
    <time datetime="{{ $value->toIso8601String() }}">{{ $value->timezone(config('sipagabel.timezone'))->translatedFormat($format) }}</time>
@else
    -
@endif
