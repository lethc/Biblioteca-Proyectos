@php
    $user = $getRecord();

    $avatar = $user->getFilamentAvatarUrl();
@endphp

<div class="flex items-center gap-3 transition-all duration-200 hover:scale-105">

    @if ($avatar)

        <img
            src="{{ $avatar }}"
            class="h-11 w-11 rounded-full object-cover border border-gray-300 dark:border-gray-700"
        >

    @else

        <div
            class="
                flex
                h-10
                w-10
                items-center
                justify-center
                rounded-full
                border
                border-gray-300 dark:border-gray-700
                bg-gray-100 dark:bg-gray-900
                text-sm
                font-semibold
            "
        >

            {{ strtoupper($user->initials()) }}

        </div>

    @endif

    <div class="flex flex-col">

        <span class="font-medium">

            {{ $user->name }}

        </span>

        <span class="text-xs text-gray-500">

            {{ $user->email }}

        </span>

    </div>

</div>
