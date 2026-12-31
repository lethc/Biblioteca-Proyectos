@php($user = $getRecord())

<div class="flex items-center gap-3">
    <x-foto-persona :user="$user" class="size-10 text-sm" />

    <div class="flex min-w-0 flex-col">
        <span class="font-medium">{{ $user->name }}</span>
        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $user->email }}</span>
    </div>
</div>
