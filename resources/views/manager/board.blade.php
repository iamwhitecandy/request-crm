<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Моя доска — активные заявки
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if($applications->isEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-10 text-center text-gray-400">
                    <p class="text-lg font-medium">Нет заявок в работе</p>
                    <p class="text-sm mt-1">Когда вы нажмёте «Обрабатывать» на заявке, она появится здесь.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                    @foreach($applications as $app)
                        @php
                            $session = $sessions[$app->id] ?? null;
                            $totalSec = $session ? $session->total_seconds : 0;
                            $active = $session && $session->paused_at === null;
                        @endphp
                        <a href="{{ route('application.show', $app) }}"
                           class="block rounded-xl shadow-sm border transition p-5 {{ $active ? 'bg-green-50/70 border-green-300 ring-2 ring-green-200 hover:ring-green-300 hover:border-green-400 hover:shadow-lg' : 'bg-white border-gray-100 hover:shadow-md hover:border-indigo-200' }}">

                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold {{ $app->color_class }}">
                                        {{ $app->status }}
                                    </span>
                                    @if($active)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-green-100 text-green-800 border border-green-200">
                                            <span class="inline-block w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                                            В работе
                                        </span>
                                    @endif
                                </div>
                                <span class="text-xs {{ $active ? 'text-green-600 font-semibold' : 'text-gray-400' }}">#{{ $app->id }}</span>
                            </div>

                            <p class="font-bold text-gray-900 text-base truncate">{{ $app->full_name }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $app->created_at->format('d.m.Y H:i') }}</p>

                            <div class="mt-4 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    @if($active)
                                        <span class="inline-block w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                                        <span class="text-sm font-mono font-bold text-green-700"
                                              data-live-timer="{{ $totalSec }}">
                                            {{ gmdate('H:i:s', $totalSec) }}
                                        </span>
                                    @else
                                        <span class="inline-block w-2 h-2 rounded-full bg-gray-300"></span>
                                        <span class="text-sm font-mono text-gray-600">{{ gmdate('H:i:s', $totalSec) }}</span>
                                    @endif
                                </div>

                                <span class="text-xs text-indigo-600 font-semibold">Открыть →</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function fmt(s) {
                const h = Math.floor(s / 3600);
                const m = Math.floor((s % 3600) / 60);
                const sec = s % 60;
                return [h, m, sec].map(v => String(v).padStart(2, '0')).join(':');
            }

            document.querySelectorAll('[data-live-timer]').forEach(function (el) {
                const base = parseInt(el.dataset.liveTimer || '0', 10);
                const loadMs = Date.now();

                setInterval(function () {
                    const elapsed = Math.floor((Date.now() - loadMs) / 1000);
                    el.textContent = fmt(base + elapsed);
                }, 1000);
            });
        });
    </script>
</x-app-layout>
