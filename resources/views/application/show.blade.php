<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    @if(auth()->user()->is_manager)
                        Заявка: {{ $application->user->name }}
                    @else
                        Моя заявка
                    @endif
                </h2>
                @if(auth()->user()->is_manager)
                    <p class="text-sm text-gray-500 mt-1">{{ $application->user->email }}</p>
                @endif
            </div>
            <button
                type="button"
                onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='{{ route('dashboard') }}'; }"
                class="text-gray-500 hover:text-gray-700 text-sm font-bold"
            >
                &larr; Назад
            </button>
        </div>
    </x-slot>

    <div class="py-12" x-data="{ activeTab: 'details', unreadCount: {{ $unreadCount ?? 0 }} }">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <div class="flex border-b border-gray-200 mb-6 bg-white rounded-t-lg px-4 pt-4 shadow-sm">
                <button
                    @click="activeTab = 'details'"
                    :class="activeTab === 'details' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="w-1/2 py-4 px-1 text-center border-b-2 font-medium text-sm focus:outline-none transition">
                    Детали заявки
                </button>
                <button
                    @click="activeTab = 'chat'; if(typeof markAsRead === 'function') markAsRead(); unreadCount = 0;"
                    :class="activeTab === 'chat' ? 'border-indigo-500 text-indigo-600' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="w-1/2 py-4 px-1 text-center border-b-2 font-medium text-sm focus:outline-none transition flex items-center justify-center gap-2">
                    Чат с менеджером

                    <template x-if="unreadCount > 0">
                        <span class="bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full animate-pulse shadow-sm" x-text="unreadCount"></span>
                    </template>
                </button>
            </div>

            @if(session('success'))
                <div class="mb-6 rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-sm font-medium text-green-800 shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div x-show="activeTab === 'details'">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-8">
                    <div class="p-6">
                        <div class="{{ $application->color_class }} border-l-4 p-4 mb-6 transition-colors duration-300 rounded-r-lg">
                            <div class="flex justify-between items-center">
                                <div class="flex items-center">
                                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                    </svg>
                                    <p class="ml-3 text-sm font-bold uppercase tracking-wider">Статус заявки</p>
                                </div>
                                <div class="text-sm font-black uppercase">{{ $application->status }}</div>
                            </div>
                        </div>

                        <div class="flex flex-col md:flex-row gap-8">
                            <div class="flex-shrink-0 mx-auto md:mx-0">
                                @if($application->photo_path)
                                    <img src="{{ asset('storage/' . $application->photo_path) }}" alt="Вложение" class="w-48 h-48 object-cover rounded-lg shadow-md border-4 border-white">
                                @else
                                    <div class="w-48 h-48 bg-gray-200 rounded-lg flex items-center justify-center text-gray-400">Нет фото</div>
                                @endif
                            </div>

                            <div class="flex-grow space-y-4">
                                <div>
                                    <span class="text-gray-500 text-xs uppercase font-bold block">ФИО</span>
                                    <span class="font-bold text-xl text-gray-900">{{ $application->full_name }}</span>
                                </div>
                                <div class="grid grid-cols-2 gap-4 text-sm">
                                    <div><span class="text-gray-500 font-bold block">Тип заявки</span> <span>{{ $application->type }}</span></div>
                                    <div><span class="text-gray-500 font-bold block">Тема</span> <span>{{ $application->subject }}</span></div>
                                    <div><span class="text-gray-500 font-bold block">Телефон</span> <span>{{ $application->phone }}</span></div>
                                    <div><span class="text-gray-500 font-bold block">Telegram</span> <span>{{ $application->telegram ?: '—' }}</span></div>
                                    <div><span class="text-gray-500 font-bold block">Код клиента</span> <span>{{ $application->client_code ?? '—' }}</span></div>
                                    <div><span class="text-gray-500 font-bold block">Дата подачи</span> <span>{{ $application->created_at->format('d.m.Y H:i') }}</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                @if(auth()->user()->is_manager)
                @php
                    $canWork = in_array($application->status, ['На рассмотрении', 'Особый']);
                    $wsActive = $mySession && $mySession->paused_at === null;
                    $wsTotalSeconds = $mySession ? $mySession->total_seconds : 0;
                    $wsStartedAt = ($mySession && $wsActive) ? $mySession->started_at->toIso8601String() : null;
                    $wsAccumulated = $mySession ? (int) $mySession->seconds : 0;
                @endphp
                <div class="bg-white border border-indigo-100 rounded-lg shadow-sm p-4 mb-4 flex flex-wrap items-center gap-4" id="work-timer-widget">
                    <div class="flex flex-col">
                        <span class="text-xs text-gray-500 uppercase font-bold mb-1">Моё время на заявке</span>
                        <span class="text-3xl font-mono font-bold text-indigo-700" id="work-timer-display">{{ gmdate('H:i:s', $wsTotalSeconds) }}</span>
                    </div>
                    @if($canWork)
                        <button id="btn-work-start" type="button"
                            class="{{ $wsActive ? 'hidden' : '' }} bg-green-600 text-white px-7 py-3 rounded-lg text-base font-bold hover:bg-green-700 transition">
                            Обрабатывать
                        </button>
                        <button id="btn-work-pause" type="button"
                            class="{{ !$wsActive ? 'hidden' : '' }} bg-yellow-500 text-white px-7 py-3 rounded-lg text-base font-bold hover:bg-yellow-600 transition">
                            Пауза
                        </button>
                    @endif
                    <span class="text-sm text-gray-500 font-medium" id="work-timer-status">
                        {{ $wsActive ? 'В обработке' : ($mySession ? 'На паузе' : 'Не начато') }}
                    </span>
                </div>

                <div class="bg-indigo-50 border-l-4 border-indigo-500 p-4 mb-8 shadow-sm sm:rounded-r-lg">
                    <h3 class="font-bold text-indigo-700 mb-2 uppercase">Управление заявкой</h3>

                    @if($allSessions->isNotEmpty())
                    <div class="mb-4 rounded-lg border border-indigo-100 bg-white p-3">
                        <p class="text-xs font-bold text-gray-500 uppercase mb-2">Менеджеры на заявке</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach($allSessions as $ws)
                                @php $wsIsActive = $ws->paused_at === null; @endphp
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold border
                                    {{ $wsIsActive
                                        ? 'bg-green-100 text-green-800 border-green-300'
                                        : 'bg-gray-100 text-gray-500 border-gray-200' }}">
                                    @if($wsIsActive)
                                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></span>
                                        {{ $ws->user->name }}
                                        <span class="font-normal opacity-70">— активен</span>
                                    @else
                                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                        {{ $ws->user->name }}
                                        <span class="font-normal opacity-70">— на паузе</span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <div class="mb-4 flex flex-col gap-2 rounded-lg border border-indigo-100 bg-white p-4">
                        <div class="text-sm text-gray-700">
                            @if($application->sheet_exported_at)
                                Последняя выгрузка в Google Sheets: {{ $application->sheet_exported_at->format('d.m.Y H:i') }}
                            @else
                                Не выгружено в Google Sheets
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <form action="{{ route('application.export-sheet', $application) }}" method="POST" class="w-full md:w-auto">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow hover:bg-emerald-700"
                                >
                                    Перенести в таблицу
                                </button>
                            </form>
                        </div>
                    </div>

                    <form id="manager-update-form" action="{{ route('application.update', $application) }}" method="POST" class="bg-white p-6 rounded-lg shadow-md mb-2 border border-indigo-100">
                        @csrf
                        @method('PATCH')

                        <h3 class="text-xl font-bold mb-6 border-b pb-2 text-indigo-700">Панель менеджера</h3>

                        <div class="mb-6 flex items-end justify-between border-b border-gray-200 pb-4">
                            <div class="w-full md:w-1/3">
                                <label class="block text-sm font-bold text-gray-700 mb-1">Статус заявки</label>
                                <select name="status" class="w-full border-gray-300 rounded-md shadow-sm bg-yellow-50 font-bold focus:ring-indigo-500">
                                    <option value="На рассмотрении" {{ $application->status == 'На рассмотрении' ? 'selected' : '' }}>На рассмотрении</option>
                                    <option value="Одобрено" {{ $application->status == 'Одобрено' ? 'selected' : '' }}>Одобрено</option>
                                    <option value="Отклонено" {{ $application->status == 'Отклонено' ? 'selected' : '' }}>Отклонено</option>
                                    <option value="Особый" {{ $application->status == 'Особый' ? 'selected' : '' }}>Особый</option>
                                </select>
                            </div>
                            <div id="manager-autosave-status" class="text-sm text-gray-500 font-medium">Автосохранение включено</div>
                        </div>

                        <h4 class="font-semibold text-gray-700 mb-3">Данные клиента</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 bg-gray-50 p-4 rounded-md">
                            <div><label class="block text-xs text-gray-500 uppercase">ФИО</label><input type="text" name="full_name" value="{{ $application->full_name }}" class="w-full text-sm border-gray-300 rounded-md py-1 shadow-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Телефон</label><input type="text" name="phone" value="{{ $application->phone }}" class="w-full text-sm border-gray-300 rounded-md py-1 shadow-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Telegram</label><input type="text" name="telegram" value="{{ $application->telegram }}" class="w-full text-sm border-gray-300 rounded-md py-1 shadow-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Тема заявки</label><input type="text" name="subject" value="{{ $application->subject }}" class="w-full text-sm border-gray-300 rounded-md py-1 shadow-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Код клиента</label><input type="text" name="client_code" value="{{ $application->client_code }}" class="w-full text-sm border-gray-300 rounded-md py-1 shadow-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Компания</label><input type="text" name="company_name" value="{{ $application->company_name }}" class="w-full text-sm border-gray-300 rounded-md py-1 shadow-sm"></div>
                        </div>

                        <h4 class="font-semibold text-gray-700 mb-3">Контакты и расчёты</h4>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                            <div><label class="block text-xs text-gray-500 uppercase">Контактный Email</label><input type="email" name="contact_email" value="{{ $application->contact_email }}" class="w-full border-gray-300 rounded-md py-1 text-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Доп. Email</label><input type="email" name="secondary_email" value="{{ $application->secondary_email }}" class="w-full border-gray-300 rounded-md py-1 text-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Номер договора</label><input type="text" name="account_number" value="{{ $application->account_number }}" class="w-full border-gray-300 rounded-md py-1 text-sm font-mono"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Внешняя ссылка</label><input type="url" name="external_url" value="{{ $application->external_url }}" class="w-full border-gray-300 rounded-md py-1 text-sm text-blue-600"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Бюджет</label><input type="text" name="budget_limit" value="{{ $application->budget_limit }}" class="w-full border-gray-300 rounded-md py-1 text-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Оплата</label><input type="text" name="payment_status" value="{{ $application->payment_status }}" class="w-full border-gray-300 rounded-md py-1 text-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Сумма</label><input type="text" name="price" value="{{ $application->price }}" class="w-full border-gray-300 rounded-md py-1 text-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Валюта</label><input type="text" name="currency" value="{{ $application->currency }}" class="w-full border-gray-300 rounded-md py-1 text-sm" placeholder="USD / EUR / RUB"></div>
                        </div>

                        @php
                            $stageOptions = [
                                'Новая',
                                'В проверке',
                                'Ожидает ответа клиента',
                                'На согласовании',
                                'Подготовка документов',
                                'Готово к выдаче',
                                'Завершено',
                                'Архив',
                                'Отказ клиента',
                            ];

                            $sourceChannelOptions = [
                                'Сайт',
                                'Партнёр A',
                                'Партнёр B',
                                'Реклама',
                                'Рекомендация',
                                'Прямое обращение',
                            ];

                            $departmentOptions = [
                                'Отдел продаж',
                                'Поддержка',
                                'Сопровождение',
                                'Логистика',
                                'B2B',
                                'Финансы',
                            ];

                            $serviceTierOptions = [
                                'Базовый',
                                'Стандарт',
                                'Бизнес',
                                'Премиум',
                                'Корпоративный',
                            ];
                        @endphp

                        <h4 class="font-semibold text-gray-700 mb-3">Параметры обработки</h4>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6 bg-blue-50 p-4 rounded-md">
                            <div>
                                <label class="block text-xs text-gray-500 uppercase">Источник</label>
                                <select name="source_channel" class="w-full border-gray-300 rounded-md py-1 text-sm">
                                    <option value="">—</option>
                                    @foreach($sourceChannelOptions as $option)
                                        <option value="{{ $option }}" {{ $application->source_channel === $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 uppercase">Направление</label>
                                <select name="department" class="w-full border-gray-300 rounded-md py-1 text-sm">
                                    <option value="">—</option>
                                    @foreach($departmentOptions as $option)
                                        <option value="{{ $option }}" {{ $application->department === $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="block text-xs text-gray-500 uppercase">Внешний ID</label><input type="text" name="external_ref" value="{{ $application->external_ref }}" class="w-full border-gray-300 rounded-md py-1 text-sm"></div>
                            <div>
                                <label class="block text-xs text-gray-500 uppercase">Тариф</label>
                                <select name="service_tier" class="w-full border-gray-300 rounded-md py-1 text-sm">
                                    <option value="">—</option>
                                    @if($application->service_tier && !in_array($application->service_tier, $serviceTierOptions, true))
                                        <option value="{{ $application->service_tier }}" selected>{{ $application->service_tier }}</option>
                                    @endif
                                    @foreach($serviceTierOptions as $option)
                                        <option value="{{ $option }}" {{ $application->service_tier === $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div><label class="block text-xs text-gray-500 uppercase">Регион</label><input type="text" name="region" value="{{ $application->region }}" class="w-full border-gray-300 rounded-md py-1 text-sm"></div>
                            <div><label class="block text-xs text-gray-500 uppercase">Группа / Партия</label><input type="text" name="batch_code" value="{{ $application->batch_code }}" class="w-full border-gray-300 rounded-md py-1 text-sm"></div>
                            <div>
                                <label class="block text-xs text-gray-500 uppercase">Этап</label>
                                <select name="stage" class="w-full border-gray-300 rounded-md py-1 text-sm">
                                    <option value="">—</option>
                                    @foreach($stageOptions as $option)
                                        <option value="{{ $option }}" {{ $application->stage === $option ? 'selected' : '' }}>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <h4 class="font-semibold text-gray-700 mb-3">Автозаполняемые поля</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 bg-gray-50 p-4 rounded-md text-sm">
                            <div>
                                <span class="block text-xs text-gray-500 uppercase">Текущий менеджер</span>
                                <span class="font-medium text-gray-800">{{ $application->manager ?: '—' }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-gray-500 uppercase">Дата этапа</span>
                                <span class="font-medium text-gray-800">{{ $application->stage_date ?: '—' }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-gray-500 uppercase">Дата обработки</span>
                                <span class="font-medium text-gray-800">{{ $application->processed_date ?: '—' }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-gray-500 uppercase">Время</span>
                                <span class="font-medium text-gray-800">{{ $application->processed_time ?: '—' }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-gray-500 uppercase">Первый менеджер</span>
                                <span class="font-medium text-gray-800">{{ $application->first_manager ?: '—' }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-gray-500 uppercase">Первая выгрузка</span>
                                <span class="font-medium text-gray-800">{{ $application->first_time ?: '—' }}</span>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-sm font-semibold text-gray-700 mb-1 font-bold">Доп. информация</label>
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <button type="button" id="save-additional-info-template" class="px-3 py-1.5 text-xs font-semibold rounded-md bg-emerald-100 text-emerald-700 hover:bg-emerald-200">Сохранить текущий текст</button>
                                <span id="additional-info-templates-empty" class="text-xs text-gray-500">Нет сохраненных заготовок</span>
                            </div>
                            <div id="additional-info-templates" class="mb-2 flex flex-wrap gap-2"></div>
                            <textarea id="additional-info-textarea" name="additional_info" rows="3" class="w-full border-gray-300 rounded-md text-sm shadow-sm">{{ $application->additional_info }}</textarea>
                        </div>

                    </form>
                </div>
                @endif
            </div>

            <div x-show="activeTab === 'chat'" style="display: none;" class="mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg h-[550px] flex flex-col border border-gray-100">
                    <div id="chat-container" class="flex-1 p-6 overflow-y-auto bg-gray-50 flex flex-col">
                        @include('application.partials.messages')
                    </div>

                    <div class="p-4 bg-white border-t border-gray-200">
                        <form id="message-form" action="{{ route('application.message', $application->id) }}" method="POST" enctype="multipart/form-data" class="flex gap-2 items-center">
                            @csrf
                            <input id="message-photo" type="file" name="photo" accept="image/*" class="hidden">
                            <label for="message-photo" class="cursor-pointer bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-full p-2 w-10 h-10 flex items-center justify-center shadow-sm transition" title="Прикрепить фото">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16l4-4a3 3 0 014.243 0L16 16m-2-2l1-1a3 3 0 014.243 0L21 14m-6-9h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                            </label>
                            <input type="text" name="body" placeholder="Напишите сообщение..." class="flex-1 border-gray-300 rounded-full px-4 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" autocomplete="off">
                            <button type="submit" class="bg-indigo-600 text-white rounded-full p-2 w-10 h-10 flex items-center justify-center hover:bg-indigo-700 shadow-sm transition">
                                <svg class="w-5 h-5 transform rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                            </button>
                        </form>

                        <div id="message-photo-indicator" class="hidden mt-2 items-center justify-between bg-indigo-50 border border-indigo-100 rounded-md px-3 py-2 text-xs text-indigo-700">
                            <span id="message-photo-name" class="truncate">Фото прикреплено</span>
                            <button id="remove-message-photo" type="button" class="text-red-500 hover:text-red-700 font-bold">Открепить</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chatContainer = document.getElementById('chat-container');
            const messageForm = document.getElementById('message-form');
            const managerUpdateForm = document.getElementById('manager-update-form');
            const managerAutosaveStatus = document.getElementById('manager-autosave-status');
            const messagePhotoInput = document.getElementById('message-photo');
            const messagePhotoIndicator = document.getElementById('message-photo-indicator');
            const messagePhotoName = document.getElementById('message-photo-name');
            const removeMessagePhotoButton = document.getElementById('remove-message-photo');
            const applicationId = "{{ $application->id }}";

            let managerAutosaveTimer = null;
            let managerAutosaveInFlight = false;

            window.markAsRead = function () {
                fetch(`/application/${applicationId}/mark-as-read`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).catch(err => console.error('Error marking as read:', err));
            };

            function fetchMessages() {
                fetch(`/application/${applicationId}/messages`)
                    .then(response => response.text())
                    .then(html => {
                        chatContainer.innerHTML = html;
                    });
            }

            if (messageForm) {
                const bodyInput = messageForm.querySelector('input[name="body"]');

                const togglePhotoIndicator = () => {
                    if (messagePhotoInput && messagePhotoInput.files.length > 0) {
                        messagePhotoIndicator.classList.remove('hidden');
                        messagePhotoIndicator.classList.add('flex');
                        messagePhotoName.textContent = messagePhotoInput.files[0].name;
                    } else {
                        messagePhotoIndicator.classList.add('hidden');
                        messagePhotoIndicator.classList.remove('flex');
                        messagePhotoName.textContent = 'Фото прикреплено';
                    }
                };

                if (messagePhotoInput) {
                    messagePhotoInput.addEventListener('change', togglePhotoIndicator);
                }

                const attachImageFromClipboard = (event) => {
                    if (!messagePhotoInput || !event.clipboardData) {
                        return;
                    }

                    const items = Array.from(event.clipboardData.items || []);
                    const imageItem = items.find((item) => item.type && item.type.startsWith('image/'));

                    if (!imageItem) {
                        return;
                    }

                    const file = imageItem.getAsFile();
                    if (!file) {
                        return;
                    }

                    const dt = new DataTransfer();
                    dt.items.add(file);
                    messagePhotoInput.files = dt.files;
                    togglePhotoIndicator();
                    event.preventDefault();
                };

                messageForm.addEventListener('paste', attachImageFromClipboard);

                if (bodyInput) {
                    bodyInput.addEventListener('paste', attachImageFromClipboard);
                }

                if (removeMessagePhotoButton) {
                    removeMessagePhotoButton.addEventListener('click', function () {
                        if (messagePhotoInput) {
                            messagePhotoInput.value = '';
                            togglePhotoIndicator();
                        }
                    });
                }

                messageForm.addEventListener('submit', function (e) {
                    e.preventDefault();

                    if ((!bodyInput || bodyInput.value.trim() === '') && (!messagePhotoInput || messagePhotoInput.files.length === 0)) {
                        return;
                    }

                    const formData = new FormData(this);
                    fetch(this.getAttribute('action'), {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    }).then(response => {
                        if (response.ok) {
                            this.reset();
                            togglePhotoIndicator();
                            fetchMessages();
                            return;
                        }

                        alert('Не удалось отправить сообщение. Проверьте файл и попробуйте снова.');
                    });
                });
            }

            if (managerUpdateForm) {
                const setAutosaveStatus = (text, className = 'text-gray-500') => {
                    if (!managerAutosaveStatus) return;
                    managerAutosaveStatus.textContent = text;
                    managerAutosaveStatus.className = `text-sm font-medium ${className}`;
                };

                const templatesContainer = document.getElementById('additional-info-templates');
                const templatesEmptyState = document.getElementById('additional-info-templates-empty');
                const saveTemplateButton = document.getElementById('save-additional-info-template');
                const additionalInfoTextarea = document.getElementById('additional-info-textarea');
                const templateStorageKey = 'crm_additional_info_templates_v1';

                const readTemplates = () => {
                    try {
                        const raw = localStorage.getItem(templateStorageKey);
                        const parsed = raw ? JSON.parse(raw) : [];

                        if (!Array.isArray(parsed)) {
                            return [];
                        }

                        return parsed.filter((item) => item && typeof item.name === 'string' && typeof item.text === 'string');
                    } catch (error) {
                        console.error('Failed to parse local additional info templates:', error);
                        return [];
                    }
                };

                const writeTemplates = (templates) => {
                    localStorage.setItem(templateStorageKey, JSON.stringify(templates));
                };

                const renderTemplateTags = () => {
                    if (!templatesContainer) {
                        return;
                    }

                    const templates = readTemplates();

                    templatesContainer.innerHTML = '';

                    if (templatesEmptyState) {
                        templatesEmptyState.classList.toggle('hidden', templates.length > 0);
                    }

                    templates.forEach((template) => {
                        const tag = document.createElement('div');
                        tag.className = 'inline-flex items-center gap-1 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1';

                        const applyButton = document.createElement('button');
                        applyButton.type = 'button';
                        applyButton.className = 'text-xs font-semibold text-indigo-700 hover:text-indigo-900';
                        applyButton.textContent = `#${template.name}`;
                        applyButton.title = 'Нажмите, чтобы вставить шаблон';
                        applyButton.addEventListener('click', () => {
                            if (!additionalInfoTextarea) {
                                return;
                            }

                            const currentText = additionalInfoTextarea.value.trim();
                            additionalInfoTextarea.value = currentText
                                ? `${currentText}\n${template.text}`
                                : template.text;
                            additionalInfoTextarea.dispatchEvent(new Event('input', { bubbles: true }));
                        });

                        const removeButton = document.createElement('button');
                        removeButton.type = 'button';
                        removeButton.className = 'text-xs font-bold text-red-500 hover:text-red-700';
                        removeButton.textContent = 'x';
                        removeButton.title = `Удалить шаблон ${template.name}`;
                        removeButton.addEventListener('click', () => {
                            if (!confirm(`Удалить заготовку "${template.name}"?`)) {
                                return;
                            }

                            const nextTemplates = readTemplates().filter((item) => item.name !== template.name);
                            writeTemplates(nextTemplates);
                            renderTemplateTags();
                        });

                        tag.appendChild(applyButton);
                        tag.appendChild(removeButton);
                        templatesContainer.appendChild(tag);
                    });
                };

                renderTemplateTags();

                if (saveTemplateButton && additionalInfoTextarea) {
                    saveTemplateButton.addEventListener('click', () => {
                        const text = additionalInfoTextarea.value.trim();

                        if (!text) {
                            alert('Введите текст в поле "Доп. информация", чтобы сохранить заготовку.');
                            return;
                        }

                        const nameInput = prompt('Название заготовки:');
                        const name = nameInput ? nameInput.trim() : '';

                        if (!name) {
                            return;
                        }

                        const templates = readTemplates();
                        const existingIndex = templates.findIndex((template) => template.name === name);

                        if (existingIndex >= 0) {
                            if (!confirm('Заготовка с таким названием уже есть. Перезаписать?')) {
                                return;
                            }

                            templates[existingIndex].text = text;
                        } else {
                            templates.push({ name, text });
                        }

                        writeTemplates(templates);
                        renderTemplateTags();
                    });
                }

                const runAutosave = () => {
                    if (managerAutosaveInFlight) {
                        return;
                    }

                    managerAutosaveInFlight = true;
                    setAutosaveStatus('Сохраняем...', 'text-indigo-600');

                    const formData = new FormData(managerUpdateForm);

                    fetch(managerUpdateForm.getAttribute('action'), {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': formData.get('_token') || '{{ csrf_token() }}',
                        },
                    })
                    .then(async (response) => {
                        const contentType = response.headers.get('content-type') || '';

                        if (!response.ok) {
                            if (response.status === 401) {
                                throw new Error('AUTH_REQUIRED');
                            }

                            if (response.status === 403) {
                                throw new Error('FORBIDDEN');
                            }

                            if (response.status === 419) {
                                throw new Error('SESSION_EXPIRED');
                            }

                            let errorMessage = '';
                            if (contentType.includes('application/json')) {
                                const payload = await response.json().catch(() => null);
                                errorMessage = payload?.message || '';
                            }

                            throw new Error(errorMessage || `HTTP_${response.status}`);
                        }

                        if (!contentType.includes('application/json')) {
                            throw new Error('INVALID_RESPONSE');
                        }

                        return response.json();
                    })
                    .then(() => {
                        setAutosaveStatus('Сохранено', 'text-green-600');
                    })
                    .catch((error) => {
                        if (error.message === 'AUTH_REQUIRED' || error.message === 'SESSION_EXPIRED') {
                            setAutosaveStatus('Сессия истекла — обновите страницу', 'text-red-600');
                            return;
                        }

                        if (error.message === 'FORBIDDEN') {
                            setAutosaveStatus('Нет прав менеджера', 'text-red-600');
                            return;
                        }

                        setAutosaveStatus('Ошибка автосохранения', 'text-red-600');
                        console.error('Autosave error:', error);
                    })
                    .finally(() => {
                        managerAutosaveInFlight = false;
                    });
                };

                managerUpdateForm.querySelectorAll('input[name], select[name], textarea[name]').forEach((field) => {
                    const eventName = field.tagName === 'SELECT' ? 'change' : 'input';
                    field.addEventListener(eventName, () => {
                        setAutosaveStatus('Есть изменения...', 'text-gray-500');

                        clearTimeout(managerAutosaveTimer);
                        managerAutosaveTimer = setTimeout(runAutosave, 700);
                    });
                });
            }

            setInterval(fetchMessages, 2000);
        });

        @if(auth()->user()->is_manager)
        (function () {
            let isActive = @json($wsActive ?? false);
            let startedAt = @json($wsStartedAt ?? null);
            let startedAtMs = null;
            let accumulated = @json($wsAccumulated ?? 0);
            const initialTotal = @json($wsTotalSeconds ?? 0);
            const canWork = @json($canWork ?? false);
            const appId = "{{ $application->id }}";
            const csrf = '{{ csrf_token() }}';

            const display = document.getElementById('work-timer-display');
            const statusEl = document.getElementById('work-timer-status');
            const btnStart = document.getElementById('btn-work-start');
            const btnPause = document.getElementById('btn-work-pause');

            let tickInterval = null;

            function fmt(s) {
                const h = Math.floor(s / 3600);
                const m = Math.floor((s % 3600) / 60);
                const sec = s % 60;
                return [h, m, sec].map(v => String(v).padStart(2, '0')).join(':');
            }

            function setStartedAt(value) {
                startedAt = value;
                if (!value) {
                    startedAtMs = null;
                    return;
                }

                const parsed = Date.parse(value);
                startedAtMs = Number.isFinite(parsed) ? parsed : Date.now();
            }

            function startFromNow() {
                startedAtMs = Date.now();
            }

            function currentTotal() {
                let total = accumulated;
                if (isActive && startedAtMs !== null) {
                    total += Math.max(0, Math.floor((Date.now() - startedAtMs) / 1000));
                }
                return total;
            }

            function tick() {
                if (display) display.textContent = fmt(currentTotal());
            }

            function startTick() {
                stopTick();
                tickInterval = setInterval(tick, 1000);
                tick();
            }

            function stopTick() {
                if (tickInterval) {
                    clearInterval(tickInterval);
                    tickInterval = null;
                }
            }

            async function handleStart(event) {
                event?.preventDefault();
                if (btnStart) btnStart.disabled = true;
                try {
                    isActive = true;
                    startFromNow();
                    btnStart?.classList.add('hidden');
                    btnPause?.classList.remove('hidden');
                    if (statusEl) statusEl.textContent = 'В обработке';
                    startTick();

                    const res = await fetch(`/application/${appId}/work-session/start`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await res.json();
                    if (data.active) {
                        isActive = true;
                        accumulated = Number(data.seconds ?? accumulated);
                        startFromNow();
                        btnStart?.classList.add('hidden');
                        btnPause?.classList.remove('hidden');
                        if (statusEl) statusEl.textContent = 'В обработке';
                        startTick();
                    }
                } catch (_) {
                    isActive = false;
                    setStartedAt(null);
                    btnStart?.classList.remove('hidden');
                    btnPause?.classList.add('hidden');
                    if (statusEl) statusEl.textContent = 'Ошибка старта';
                    stopTick();
                    tick();
                } finally {
                    if (btnStart) btnStart.disabled = false;
                }
            }

            async function handlePause(event) {
                event?.preventDefault();
                if (btnPause) btnPause.disabled = true;
                try {
                    const res = await fetch(`/application/${appId}/work-session/pause`, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await res.json();
                    if (!data.active) {
                        isActive = false;
                        setStartedAt(null);
                        accumulated = Number(data.total_seconds ?? accumulated);
                        btnStart?.classList.remove('hidden');
                        btnPause?.classList.add('hidden');
                        if (statusEl) statusEl.textContent = 'На паузе';
                        stopTick();
                        tick();
                    }
                } finally {
                    if (btnPause) btnPause.disabled = false;
                }
            }

            if (canWork) {
                btnStart?.addEventListener('click', handleStart);
                btnPause?.addEventListener('click', handlePause);
            }

            if (isActive) {
                const initialDelta = Math.max(0, Number(initialTotal) - Number(accumulated));
                startedAtMs = Date.now() - (initialDelta * 1000);
                startTick();
            } else {
                setStartedAt(startedAt);
                tick();
            }
        })();
        @endif
    </script>
</x-app-layout>
