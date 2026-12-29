@props(['enum'])

<flux:badge :color="$enum->color()" {{ $attributes }}>{{ $enum->label() }}</flux:badge>
