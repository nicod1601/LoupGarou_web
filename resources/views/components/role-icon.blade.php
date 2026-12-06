{{-- Illustration d'un rôle : <x-role-icon role="voyante" class="size-8" /> --}}
@props(['role' => null])
@php
    $image = config("loupgarou.roles.{$role}.image", 'images/roles/inconnu.svg');
    $label = config("loupgarou.roles.{$role}.label", '');
@endphp
<img src="{{ asset($image) }}" alt="{{ $label }}" title="{{ $label }}" loading="lazy" decoding="async"
     {{ $attributes->class(['role-icon']) }}>
