@props(['user'])

{{-- El nombre va siempre al lado: la foto no necesita texto alternativo. --}}
@if ($foto = $user->getFilamentAvatarUrl())
    <img src="{{ $foto }}" alt=""
        {{ $attributes->class('shrink-0 rounded-full border border-gray-300 object-cover dark:border-gray-700') }}>
@else
    <span aria-hidden="true"
        {{ $attributes->class('flex shrink-0 items-center justify-center rounded-full border border-gray-300 bg-gray-100 font-semibold dark:border-gray-700 dark:bg-gray-900') }}>
        {{ mb_strtoupper($user->initials()) }}
    </span>
@endif
