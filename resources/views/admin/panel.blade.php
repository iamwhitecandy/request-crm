<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Админ-панель
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Всего аккаунтов</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $usersCount }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Менеджеров</p>
                    <p class="text-2xl font-bold text-indigo-700">{{ $managersCount }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-500">Администраторов</p>
                    <p class="text-2xl font-bold text-emerald-700">{{ $adminsCount }}</p>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-4">
                <div class="flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between mb-3">
                    <h3 class="text-base font-semibold text-gray-900">Сводная статистика</h3>

                    <form action="{{ route('admin.panel') }}" method="GET" class="flex flex-wrap items-center gap-2 text-xs">
                        <select name="stats_scope" class="border-gray-300 rounded-md text-xs py-1.5 min-w-[220px]">
                            <option value="all" {{ $statsScope === 'all' ? 'selected' : '' }}>Общая статистика</option>
                            @foreach($statsManagers as $mgr)
                                <option value="mgr:{{ $mgr }}" {{ $statsScope === 'manager' && $statsManager === $mgr ? 'selected' : '' }}>
                                    Менеджер: {{ $mgr }}
                                </option>
                            @endforeach
                        </select>
                        <select name="stats_mode" class="border-gray-300 rounded-md text-xs py-1.5">
                            <option value="day" {{ $statsMode === 'day' ? 'selected' : '' }}>По дням</option>
                            <option value="month" {{ $statsMode === 'month' ? 'selected' : '' }}>По месяцам</option>
                            <option value="applications" {{ $statsMode === 'applications' ? 'selected' : '' }}>По анкетам</option>
                        </select>
                        <input type="date" name="stats_start" value="{{ $statsStart->format('Y-m-d') }}" class="border-gray-300 rounded-md text-xs py-1.5">
                        <input type="date" name="stats_end" value="{{ $statsEnd->format('Y-m-d') }}" class="border-gray-300 rounded-md text-xs py-1.5">
                        <button type="submit" class="bg-indigo-600 text-white px-3 py-1.5 rounded-md hover:bg-indigo-700 font-semibold">Показать</button>
                    </form>
                </div>

                @php
                    $total = (int) ($statsTotals->total_count ?? 0);
                    $approved = (int) ($statsTotals->approved_count ?? 0);
                    $rejected = (int) ($statsTotals->rejected_count ?? 0);
                    $active = (int) ($statsTotals->active_count ?? 0);
                    $conv = $total > 0 ? ($approved / $total) * 100 : 0;
                    $fmtSeconds = function ($seconds) {
                        $seconds = max(0, (int) round((float) $seconds));
                        $h = intdiv($seconds, 3600);
                        $m = intdiv($seconds % 3600, 60);
                        $s = $seconds % 60;
                        return sprintf('%02d:%02d:%02d', $h, $m, $s);
                    };
                @endphp

                <div class="mb-3 flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2 py-1 rounded-md bg-gray-100 text-gray-700">Режим: <b>{{ $statsScope === 'all' ? 'Общая' : 'Индивидуально' }}</b></span>
                    @if($statsScope === 'manager')
                        <span class="px-2 py-1 rounded-md bg-indigo-100 text-indigo-700">Менеджер: <b>{{ $statsManager ?: 'не выбран' }}</b></span>
                    @endif
                    <span class="px-2 py-1 rounded-md bg-emerald-100 text-emerald-700">Всего: <b>{{ $total }}</b></span>
                    <span class="px-2 py-1 rounded-md bg-green-100 text-green-700">Ок: <b>{{ $approved }}</b></span>
                    <span class="px-2 py-1 rounded-md bg-red-100 text-red-700">Отк.: <b>{{ $rejected }}</b></span>
                    <span class="px-2 py-1 rounded-md bg-amber-100 text-amber-700">В раб.: <b>{{ $active }}</b></span>
                    <span class="px-2 py-1 rounded-md bg-indigo-100 text-indigo-700">Конв.: <b>{{ number_format($conv, 1, '.', ' ') }}%</b></span>
                </div>

                @if($statsScope === 'manager' && empty($statsManager))
                    <div class="rounded-md border border-dashed border-gray-300 bg-gray-50 px-3 py-2 text-xs text-gray-500">
                        Для индивидуальной статистики выберите менеджера.
                    </div>
                @elseif($statsMode === 'applications')
                    <div class="border border-gray-100 rounded-md overflow-x-auto">
                        <table class="min-w-full text-xs whitespace-nowrap">
                            <thead class="bg-gray-100/70">
                                <tr>
                                    <th class="px-2 py-1.5 text-left">Дата</th>
                                    <th class="px-2 py-1.5 text-left">ID</th>
                                    <th class="px-2 py-1.5 text-left">ФИО</th>
                                    <th class="px-2 py-1.5 text-left">Телефон</th>
                                    <th class="px-2 py-1.5 text-left">Статус</th>
                                    <th class="px-2 py-1.5 text-left">Ответственный</th>
                                    <th class="px-2 py-1.5 text-left">Время по менеджерам</th>
                                    <th class="px-2 py-1.5 text-left">Время на анкету</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($applicationRows as $row)
                                    <tr class="border-t">
                                        <td class="px-2 py-1.5">{{ \Carbon\Carbon::parse($row->created_at)->format('d.m.Y H:i') }}</td>
                                        <td class="px-2 py-1.5 font-semibold">{{ $row->id }}</td>
                                        <td class="px-2 py-1.5">{{ $row->full_name }}</td>
                                        <td class="px-2 py-1.5">{{ $row->phone }}</td>
                                        <td class="px-2 py-1.5">{{ $row->status }}</td>
                                        <td class="px-2 py-1.5">{{ $row->manager ?: '—' }}</td>
                                        <td class="px-2 py-1.5">{{ $row->manager_times ?? '—' }}</td>
                                        <td class="px-2 py-1.5 font-mono">{{ $fmtSeconds($row->processing_seconds ?? 0) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="px-2 py-2 text-center text-gray-400" colspan="8">Нет данных</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="border border-gray-100 rounded-md overflow-x-auto">
                        <table class="min-w-full text-xs whitespace-nowrap">
                            <thead class="bg-gray-100/70">
                                <tr>
                                    <th class="px-2 py-1.5 text-left">{{ $statsMode === 'month' ? 'Период' : 'Дата' }}</th>
                                    <th class="px-2 py-1.5 text-right">Всего (сумма)</th>
                                    @if($statsScope === 'all' || $statsMode === 'month')
                                        <th class="px-2 py-1.5 text-right">Всего (ср.)</th>
                                    @endif
                                    <th class="px-2 py-1.5 text-right text-green-700">Удачно (сумма)</th>
                                    @if($statsScope === 'all' || $statsMode === 'month')
                                        <th class="px-2 py-1.5 text-right">Удачно (ср.)</th>
                                    @endif
                                    <th class="px-2 py-1.5 text-right text-red-700">Неудачно (сумма)</th>
                                    @if($statsScope === 'all' || $statsMode === 'month')
                                        <th class="px-2 py-1.5 text-right">Неудачно (ср.)</th>
                                    @endif
                                    <th class="px-2 py-1.5 text-right text-amber-700">В раб.</th>
                                    <th class="px-2 py-1.5 text-right">Ср. время/анкета</th>
                                    <th class="px-2 py-1.5 text-right">Конв.</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($statsRows as $row)
                                    @php
                                        $rowTotal = (int) $row->total_sum;
                                        $rowSuccess = (int) $row->success_sum;
                                        $rowFail = (int) $row->fail_sum;
                                        $rowConv = $rowTotal > 0 ? ($rowSuccess / $rowTotal) * 100 : 0;
                                    @endphp
                                    <tr class="border-t">
                                        <td class="px-2 py-1.5 font-semibold">{{ $statsMode === 'month' ? \Carbon\Carbon::parse($row->period_key)->format('m.Y') : \Carbon\Carbon::parse($row->period_key)->format('d.m.Y') }}</td>
                                        <td class="px-2 py-1.5 text-right">{{ $rowTotal }}</td>
                                        @if($statsScope === 'all' || $statsMode === 'month')
                                            <td class="px-2 py-1.5 text-right">{{ number_format((float) $row->total_avg, 1, '.', ' ') }}</td>
                                        @endif
                                        <td class="px-2 py-1.5 text-right text-green-700">{{ $rowSuccess }}</td>
                                        @if($statsScope === 'all' || $statsMode === 'month')
                                            <td class="px-2 py-1.5 text-right">{{ number_format((float) $row->success_avg, 1, '.', ' ') }}</td>
                                        @endif
                                        <td class="px-2 py-1.5 text-right text-red-700">{{ $rowFail }}</td>
                                        @if($statsScope === 'all' || $statsMode === 'month')
                                            <td class="px-2 py-1.5 text-right">{{ number_format((float) $row->fail_avg, 1, '.', ' ') }}</td>
                                        @endif
                                        <td class="px-2 py-1.5 text-right text-amber-700">{{ $row->active_count }}</td>
                                        <td class="px-2 py-1.5 text-right font-mono">{{ $fmtSeconds($row->avg_time_seconds ?? 0) }}</td>
                                        <td class="px-2 py-1.5 text-right font-semibold">{{ number_format($rowConv, 1, '.', ' ') }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="px-2 py-2 text-center text-gray-400" colspan="{{ ($statsScope === 'all' || $statsMode === 'month') ? 10 : 7 }}">Нет данных</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-900">Управление пользователями</h3>
                <p class="text-sm text-gray-600 mt-1">Создание/удаление аккаунтов и управление статусом менеджера.</p>
                <div class="mt-4">
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700">
                        Открыть раздел
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
