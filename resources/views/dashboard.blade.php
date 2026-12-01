<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Мои заявки') }}
            </h2>
            <a href="{{ route('application.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded text-sm">
                + Подать новую
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            @if($applications->isEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-center text-gray-500">
                    У вас пока нет поданных заявок.
                </div>
            @else
                @foreach($applications as $app)
                <a href="{{ route('application.show', $app->id) }}" class="block mb-6 no-underline text-current">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6 relative">

                        <div class="{{ $app->color_class }} border-l-4 p-4 mb-4 flex justify-between items-center">
                            <p class="text-sm text-gray-700 font-bold">Статус заявки</p>
                            <div class="flex items-center gap-4">
                                <p class="text-lg font-bold">{{ $app->status }}</p>
                                <div class="unread-badge-{{ $app->id }}" style="display: none;">
                                    <span class="inline-flex items-center justify-center w-6 h-6 bg-red-500 text-white rounded-full text-xs font-bold">
                                        <span class="unread-count-{{ $app->id }}">0</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="p-6 flex flex-col-reverse md:flex-row justify-between items-start">

                            <div class="w-full md:w-2/3 space-y-4">
                                <div>
                                    <span class="block text-xs text-gray-400 uppercase tracking-wider">ФИО</span>
                                    <span class="block text-gray-900 font-medium text-lg">{{ $app->full_name }}</span>
                                </div>

                                <div>
                                    <span class="block text-xs text-gray-400 uppercase tracking-wider">Тип заявки</span>
                                    <span class="block text-gray-900 font-medium">{{ $app->type }}</span>
                                </div>

                                <div>
                                    <span class="block text-xs text-gray-400 uppercase tracking-wider">Тема заявки</span>
                                    <span class="block text-gray-900 font-medium">{{ $app->subject }}</span>
                                </div>

                                <div>
                                    <span class="block text-xs text-gray-400 uppercase tracking-wider">Код клиента</span>
                                    <span class="block text-gray-900 font-medium">{{ $app->client_code ?? 'Не указан' }}</span>
                                </div>

                                <div>
                                    <span class="block text-xs text-gray-400 uppercase tracking-wider">Телефон</span>
                                    <span class="block text-gray-900 font-medium">{{ $app->phone }}</span>
                                </div>

                                <div>
                                    <span class="block text-xs text-gray-400 uppercase tracking-wider">Дата подачи</span>
                                    <span class="block text-gray-900 font-medium">{{ $app->created_at->format('d.m.Y') }}</span>
                                </div>
                            </div>

                            <div class="w-full md:w-1/3 flex justify-center md:justify-end mb-6 md:mb-0">
                                @if($app->photo_path)
                                    <img src="{{ asset('storage/' . $app->photo_path) }}" alt="Вложение" class="w-32 h-32 md:w-40 md:h-40 object-cover rounded-xl shadow-lg border-4 border-white">
                                @else
                                    <div class="w-32 h-32 bg-gray-200 rounded-xl flex items-center justify-center text-gray-400">
                                        Нет фото
                                    </div>
                                @endif
                            </div>

                        </div>
                    </div>
                </a>
                @endforeach
            @endif

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const appIds = @json($applications->pluck('id'));

            function refreshUnreadBadges() {
                appIds.forEach(function(id) {
                    fetch(`/application/${id}/unread-count`)
                        .then(response => response.json())
                        .then(data => {
                            const badge = document.querySelector(`.unread-badge-${id}`);
                            const count = document.querySelector(`.unread-count-${id}`);
                            if (!badge || !count) return;

                            if (data.unread_count > 0) {
                                count.textContent = data.unread_count;
                                badge.style.display = 'inline-flex';
                            } else {
                                badge.style.display = 'none';
                            }
                        })
                        .catch(err => console.error('Failed to load unread count:', err));
                });
            }

            refreshUnreadBadges();
            setInterval(refreshUnreadBadges, 3000);
        });
    </script>
</x-app-layout>
