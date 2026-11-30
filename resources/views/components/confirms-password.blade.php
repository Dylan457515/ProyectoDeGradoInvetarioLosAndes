@props(['title' => __('Confirm Password'), 'content' => __('For your security, please confirm your password to continue.'), 'button' => __('Confirm')])

@php
    $confirmableId = md5($attributes->wire('then'));
@endphp

<span
    {{ $attributes->wire('then') }}
    x-data
    x-ref="span"
    x-on:click="$wire.startConfirmingPassword('{{ $confirmableId }}')"
    x-on:password-confirmed.window="setTimeout(() => $event.detail.id === '{{ $confirmableId }}' && $refs.span.dispatchEvent(new CustomEvent('then', { bubbles: false })), 250);"
>
    {{ $slot }}
</span>

@once
    <x-confirmacion-perfil id="confirmacion-perfil-2fa" :titulo="$title" :descripcion="$content"
        modelo="confirmingPassword" accion="confirmPassword" cancelar="stopConfirmingPassword"
        evento="confirming-password" campo="confirmablePassword" error="confirmable_password" :boton="$button" />
@endonce
