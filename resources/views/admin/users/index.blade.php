<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Управление аккаунтами
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md">
                    <ul class="list-disc list-inside text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Создать аккаунт</h3>

                <form method="POST" action="{{ route('admin.users.store') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @csrf
                    <div>
                        <x-input-label for="name" value="Имя" />
                        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required />
                    </div>
                    <div>
                        <x-input-label for="email" value="Email" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required />
                    </div>
                    <div>
                        <x-input-label for="password" value="Пароль" />
                        <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" required />
                    </div>
                    <div class="flex items-center mt-6">
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="is_manager" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" {{ old('is_manager') ? 'checked' : '' }}>
                            <span class="ms-2 text-sm text-gray-700">Сразу выдать статус менеджера</span>
                        </label>
                    </div>

                    <div class="md:col-span-2">
                        <x-primary-button>Создать</x-primary-button>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Пользователи</h3>
                    <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
                        <x-text-input name="search" type="text" :value="request('search')" placeholder="Имя или email" />
                        <x-primary-button>Найти</x-primary-button>
                    </form>
                </div>

                <div class="overflow-x-auto border border-gray-200 rounded-lg">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="px-4 py-3 text-left">ID</th>
                                <th class="px-4 py-3 text-left">Имя</th>
                                <th class="px-4 py-3 text-left">Email</th>
                                <th class="px-4 py-3 text-left">Менеджер</th>
                                <th class="px-4 py-3 text-left">Админ</th>
                                <th class="px-4 py-3 text-left">Действия</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($users as $user)
                                <tr>
                                    <td class="px-4 py-3">{{ $user->id }}</td>
                                    <td class="px-4 py-3">{{ $user->name }}</td>
                                    <td class="px-4 py-3">{{ $user->email }}</td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('admin.users.manager', $user) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_manager" value="{{ $user->is_manager ? 0 : 1 }}">
                                            <button type="submit" class="px-3 py-1 rounded text-xs font-semibold {{ $user->is_manager ? 'bg-indigo-100 text-indigo-700' : 'bg-gray-100 text-gray-700' }}">
                                                {{ $user->is_manager ? 'Снять' : 'Выдать' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($user->is_admin)
                                            <span class="px-2 py-1 rounded bg-emerald-100 text-emerald-700 text-xs font-semibold">Да</span>
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <form method="POST" action="{{ route('admin.users.password', $user) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input
                                                type="password"
                                                name="password"
                                                class="border-gray-300 rounded-md text-xs shadow-sm"
                                                placeholder="Новый пароль"
                                                minlength="8"
                                                required
                                            >
                                            <input
                                                type="password"
                                                name="password_confirmation"
                                                class="border-gray-300 rounded-md text-xs shadow-sm"
                                                placeholder="Повтор"
                                                minlength="8"
                                                required
                                            >
                                            <button type="submit" class="px-3 py-1 rounded bg-amber-100 text-amber-700 text-xs font-semibold">
                                                Сменить пароль
                                            </button>
                                        </form>

                                        @if ($user->id === auth()->id())
                                            <span class="text-xs text-gray-400">Текущий аккаунт</span>
                                        @elseif ($user->is_admin)
                                            <span class="text-xs text-gray-400">Защищен</span>
                                        @else
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Удалить пользователя?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-3 py-1 rounded bg-red-100 text-red-700 text-xs font-semibold">
                                                    Удалить
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-gray-500">Пользователи не найдены.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
