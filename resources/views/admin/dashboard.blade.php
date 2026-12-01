<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Кабинет менеджера
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <h3 class="text-xl font-bold mb-6 text-indigo-700">Все поступающие заявки</h3>

                    <div>
                        <div class="bg-gray-50 p-4 rounded-lg border border-gray-100 mb-4 flex flex-col xl:flex-row justify-between items-start xl:items-center gap-4">

                            <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-center gap-3 w-full xl:w-auto">
                                <input type="text" name="search" value="{{ request('search') }}" placeholder="Поиск (ФИО, Телефон, Код клиента)" class="border-gray-300 rounded-md text-sm">

                                <select name="status" class="border-gray-300 rounded-md text-sm">
                                    <option value="">Все статусы</option>
                                    <option value="На рассмотрении" {{ request('status') == 'На рассмотрении' ? 'selected' : '' }}>На рассмотрении</option>
                                    <option value="Одобрено" {{ request('status') == 'Одобрено' ? 'selected' : '' }}>Одобрено</option>
                                    <option value="Отклонено" {{ request('status') == 'Отклонено' ? 'selected' : '' }}>Отклонено</option>
                                    <option value="Особый" {{ request('status') == 'Особый' ? 'selected' : '' }}>Особый</option>
                                </select>

                                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700 text-sm font-bold">Найти</button>
                                <a href="{{ route('admin.dashboard') }}" class="text-gray-500 text-sm hover:underline">Сбросить фильтры</a>
                            </form>

                            <div class="relative" x-data="{ open: false }">
                                <button onclick="document.getElementById('columnSetup').classList.toggle('hidden')" class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-md hover:bg-gray-50 text-sm font-bold flex items-center shadow-sm whitespace-nowrap">
                                    Настройка столбцов
                                </button>

                                <div id="columnSetup" class="hidden absolute right-0 mt-2 w-64 max-h-[60vh] overflow-y-auto bg-white rounded-md shadow-2xl border border-gray-200 z-[100] p-4">
                                    <div class="flex justify-between items-center border-b pb-2 mb-2">
                                        <h4 class="text-xs font-bold text-gray-500 uppercase">Отображать:</h4>
                                        <button type="button" onclick="resetColumns()" class="text-xs text-indigo-600 hover:underline">Сбросить</button>
                                    </div>
                                    <div class="space-y-1 text-sm" id="columnCheckboxes"></div>
                                </div>
                            </div>
                        </div>

                        <div class="border border-gray-200 sm:rounded-lg overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm whitespace-nowrap" id="applicationsTable">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th data-col="actions" class="px-4 py-3 text-center font-bold text-gray-600 sticky left-0 bg-gray-100 border-r z-10">Действия</th>
                                        <th data-col="workers" class="px-4 py-3 text-left font-bold text-gray-600">В работе</th>
                                        <th data-col="id" class="px-4 py-3 text-left font-bold text-gray-600"><a href="{{ request()->fullUrlWithQuery(['sort' => 'id', 'dir' => request('dir') == 'asc' ? 'desc' : 'asc']) }}" class="hover:text-indigo-600">ID ⇅</a></th>
                                        <th data-col="date" class="px-4 py-3 text-left font-bold text-gray-600"><a href="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'dir' => request('dir') == 'asc' ? 'desc' : 'asc']) }}" class="hover:text-indigo-600">Дата созд. ⇅</a></th>
                                        <th data-col="type" class="px-4 py-3 text-left font-bold text-gray-600">Тип</th>
                                        <th data-col="status" class="px-4 py-3 text-left font-bold text-gray-600">Статус</th>
                                        <th data-col="name" class="px-4 py-3 text-left font-bold text-gray-600"><a href="{{ request()->fullUrlWithQuery(['sort' => 'full_name', 'dir' => request('dir') == 'asc' ? 'desc' : 'asc']) }}" class="hover:text-indigo-600">ФИО ⇅</a></th>
                                        <th data-col="client_code" class="px-4 py-3 text-left font-bold text-gray-600">Код клиента</th>
                                        <th data-col="phone" class="px-4 py-3 text-left font-bold text-gray-600">Телефон</th>
                                        <th data-col="subject" class="px-4 py-3 text-left font-bold text-gray-600">Тема</th>
                                        <th data-col="company_name" class="px-4 py-3 text-left font-bold text-gray-600">Компания</th>
                                        <th data-col="manager" class="px-4 py-3 text-left font-bold text-gray-600">Менеджер</th>
                                        <th data-col="first_manager" class="px-4 py-3 text-left font-bold text-gray-600">Первый менеджер</th>
                                        <th data-col="source_channel" class="px-4 py-3 text-left font-bold text-gray-600">Источник</th>
                                        <th data-col="department" class="px-4 py-3 text-left font-bold text-gray-600">Направление</th>
                                        <th data-col="external_ref" class="px-4 py-3 text-left font-bold text-gray-600">Внешний ID</th>
                                        <th data-col="service_tier" class="px-4 py-3 text-left font-bold text-gray-600">Тариф</th>
                                        <th data-col="region" class="px-4 py-3 text-left font-bold text-gray-600">Регион</th>
                                        <th data-col="budget_limit" class="px-4 py-3 text-left font-bold text-gray-600">Бюджет</th>
                                        <th data-col="processed_date" class="px-4 py-3 text-left font-bold text-gray-600"><a href="{{ request()->fullUrlWithQuery(['sort' => 'processed_date', 'dir' => request('dir') == 'asc' ? 'desc' : 'asc']) }}" class="hover:text-indigo-600">Дата обраб. ⇅</a></th>
                                        <th data-col="processed_time" class="px-4 py-3 text-left font-bold text-gray-600">Время</th>
                                        <th data-col="first_time" class="px-4 py-3 text-left font-bold text-gray-600">Первая выгрузка</th>
                                        <th data-col="contact_email" class="px-4 py-3 text-left font-bold text-gray-600">Email</th>
                                        <th data-col="secondary_email" class="px-4 py-3 text-left font-bold text-gray-600">Доп. Email</th>
                                        <th data-col="batch_code" class="px-4 py-3 text-left font-bold text-gray-600">Группа</th>
                                        <th data-col="account_number" class="px-4 py-3 text-left font-bold text-gray-600">Номер договора</th>
                                        <th data-col="external_url" class="px-4 py-3 text-left font-bold text-gray-600">Ссылка</th>
                                        <th data-col="stage" class="px-4 py-3 text-left font-bold text-gray-600">Этап</th>
                                        <th data-col="stage_date" class="px-4 py-3 text-left font-bold text-gray-600">Дата этапа</th>
                                        <th data-col="payment_status" class="px-4 py-3 text-left font-bold text-gray-600">Оплата</th>
                                        <th data-col="price" class="px-4 py-3 text-left font-bold text-gray-600">Сумма</th>
                                        <th data-col="currency" class="px-4 py-3 text-left font-bold text-gray-600">Валюта</th>
                                        <th data-col="info" class="px-4 py-3 text-left font-bold text-gray-600">Доп. инф.</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach($applications as $app)
                                    @php $appSessions = $activeSessions[$app->id] ?? collect(); @endphp
                                    <tr class="hover:bg-indigo-50 transition-colors">
                                        <td data-col="actions" class="px-4 py-3 text-center sticky left-0 bg-white border-r z-10">
                                            <div class="flex items-center justify-center gap-2">
                                                <a href="{{ route('application.show', $app) }}" class="text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-1 rounded-md font-bold text-xs shadow-sm">Открыть</a>
                                                <div class="unread-badge-manager-{{ $app->id }}" style="display: none;">
                                                    <span class="inline-flex items-center justify-center w-5 h-5 bg-red-500 text-white rounded-full text-xs font-bold">
                                                        <span class="unread-count-manager-{{ $app->id }}">0</span>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-col="workers" class="px-4 py-3">
                                            @if($appSessions->isEmpty())
                                                <span class="text-gray-300 text-xs">—</span>
                                            @else
                                                <div class="flex flex-wrap gap-1">
                                                @foreach($appSessions as $ws)
                                                    @if($ws->paused_at === null)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-green-100 text-green-800 border border-green-300" title="Активен">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse inline-block"></span>
                                                            {{ $ws->user->name }}
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-500 border border-gray-200" title="На паузе">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400 inline-block"></span>
                                                            {{ $ws->user->name }}
                                                        </span>
                                                    @endif
                                                @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td data-col="id" class="px-4 py-3">{{ $app->id }}</td>
                                        <td data-col="date" class="px-4 py-3">{{ $app->created_at->format('d.m.Y H:i') }}</td>
                                        <td data-col="type" class="px-4 py-3 text-gray-500 uppercase text-xs font-bold">{{ $app->type }}</td>
                                        <td data-col="status" class="px-4 py-3">
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $app->color_class }}">
                                                {{ $app->status }}
                                            </span>
                                        </td>
                                        <td data-col="name" class="px-4 py-3 font-bold text-gray-800">{{ $app->full_name }}</td>
                                        <td data-col="client_code" class="px-4 py-3">{{ $app->client_code ?? '—' }}</td>
                                        <td data-col="phone" class="px-4 py-3">{{ $app->phone }}</td>
                                        <td data-col="subject" class="px-4 py-3">{{ $app->subject }}</td>
                                        <td data-col="company_name" class="px-4 py-3">{{ $app->company_name ?? '—' }}</td>
                                        <td data-col="manager" class="px-4 py-3 font-bold text-indigo-600">{{ $app->manager ?? '—' }}</td>
                                        <td data-col="first_manager" class="px-4 py-3">{{ $app->first_manager ?? '—' }}</td>
                                        <td data-col="source_channel" class="px-4 py-3">{{ $app->source_channel ?? '—' }}</td>
                                        <td data-col="department" class="px-4 py-3">{{ $app->department ?? '—' }}</td>
                                        <td data-col="external_ref" class="px-4 py-3 font-mono text-xs">{{ $app->external_ref ?? '—' }}</td>
                                        <td data-col="service_tier" class="px-4 py-3">{{ $app->service_tier ?? '—' }}</td>
                                        <td data-col="region" class="px-4 py-3">{{ $app->region ?? '—' }}</td>
                                        <td data-col="budget_limit" class="px-4 py-3">{{ $app->budget_limit ?? '—' }}</td>
                                        <td data-col="processed_date" class="px-4 py-3">{{ $app->processed_date ?? '—' }}</td>
                                        <td data-col="processed_time" class="px-4 py-3">{{ $app->processed_time ?? '—' }}</td>
                                        <td data-col="first_time" class="px-4 py-3">{{ $app->first_time ?? '—' }}</td>
                                        <td data-col="contact_email" class="px-4 py-3">{{ $app->contact_email ?? '—' }}</td>
                                        <td data-col="secondary_email" class="px-4 py-3">{{ $app->secondary_email ?? '—' }}</td>
                                        <td data-col="batch_code" class="px-4 py-3">{{ $app->batch_code ?? '—' }}</td>
                                        <td data-col="account_number" class="px-4 py-3 font-mono">{{ $app->account_number ?? '—' }}</td>
                                        <td data-col="external_url" class="px-4 py-3">
                                            @if($app->external_url)
                                                <a href="{{ $app->external_url }}" target="_blank" rel="noopener noreferrer" class="text-blue-500 hover:underline">Ссылка</a>
                                            @else — @endif
                                        </td>
                                        <td data-col="stage" class="px-4 py-3">{{ $app->stage ?? '—' }}</td>
                                        <td data-col="stage_date" class="px-4 py-3">{{ $app->stage_date ?? '—' }}</td>
                                        <td data-col="payment_status" class="px-4 py-3">{{ $app->payment_status ?? '—' }}</td>
                                        <td data-col="price" class="px-4 py-3 font-bold text-green-600">{{ $app->price ?? '—' }}</td>
                                        <td data-col="currency" class="px-4 py-3">{{ $app->currency ?? '—' }}</td>
                                        <td data-col="info" class="px-4 py-3 text-xs text-gray-500 truncate max-w-xs" title="{{ $app->additional_info }}">
                                            {{ \Illuminate\Support\Str::limit($app->additional_info, 30, '...') ?? '—' }}
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-6">
                            {{ $applications->links() }}
                        </div>
                    </div>

<script>
const columns = {
    'workers': 'В работе',
    'id': 'ID',
    'date': 'Дата создания',
    'type': 'Тип',
    'status': 'Статус',
    'name': 'ФИО',
    'client_code': 'Код клиента',
    'phone': 'Телефон',
    'subject': 'Тема',
    'company_name': 'Компания',
    'manager': 'Менеджер',
    'first_manager': 'Первый менеджер',
    'source_channel': 'Источник',
    'department': 'Направление',
    'external_ref': 'Внешний ID',
    'service_tier': 'Тариф',
    'region': 'Регион',
    'budget_limit': 'Бюджет',
    'processed_date': 'Дата обработки',
    'processed_time': 'Время',
    'first_time': 'Первая выгрузка',
    'contact_email': 'Email',
    'secondary_email': 'Доп. Email',
    'batch_code': 'Группа',
    'account_number': 'Номер договора',
    'external_url': 'Ссылка',
    'stage': 'Этап',
    'stage_date': 'Дата этапа',
    'payment_status': 'Оплата',
    'price': 'Сумма',
    'currency': 'Валюта',
    'info': 'Доп. инф.'
};

const pageApplicationIds = @json($applications->pluck('id'));

document.addEventListener('DOMContentLoaded', function() {
    const checkboxContainer = document.getElementById('columnCheckboxes');

    let savedVisibleCols = JSON.parse(localStorage.getItem('crm_visible_columns'));
    if (!savedVisibleCols || savedVisibleCols.length === 0) {
        savedVisibleCols = Object.keys(columns);
    }

    let savedOrder = JSON.parse(localStorage.getItem('crm_column_order'));
    if (!savedOrder || savedOrder.length !== Object.keys(columns).length) {
        const defaultOrder = Object.keys(columns);
        savedOrder = savedOrder ? [...new Set([...savedOrder, ...defaultOrder])].filter(k => columns[k]) : defaultOrder;
    }

    savedOrder.forEach(colKey => {
        if (!columns[colKey]) return;

        const isChecked = savedVisibleCols.includes(colKey) ? 'checked' : '';
        const html = `
            <div draggable="true" class="drag-item flex items-center space-x-2 cursor-move p-1.5 hover:bg-indigo-50 rounded transition-colors" data-key="${colKey}">
                <span class="text-gray-400 select-none cursor-move" title="Зажмите и перетащите">⋮⋮</span>
                <label class="flex items-center space-x-3 cursor-pointer w-full m-0">
                    <input type="checkbox" class="column-toggle rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4 pointer-events-auto" data-target="${colKey}" ${isChecked}>
                    <span class="text-gray-700 font-medium select-none">${columns[colKey]}</span>
                </label>
            </div>
        `;
        checkboxContainer.insertAdjacentHTML('beforeend', html);
    });

    let draggedItem = null;
    document.querySelectorAll('.drag-item').forEach(item => {
        item.addEventListener('dragstart', function() {
            draggedItem = this;
            setTimeout(() => this.classList.add('opacity-40'), 0);
        });

        item.addEventListener('dragend', function() {
            draggedItem = null;
            this.classList.remove('opacity-40');
            document.querySelectorAll('.drag-item').forEach(el => el.classList.remove('border-t-2', 'border-indigo-500', 'border-b-2'));
        });

        item.addEventListener('dragover', function(e) {
            e.preventDefault();
            if (this === draggedItem) return;
            const bounding = this.getBoundingClientRect();
            const offset = bounding.y + (bounding.height / 2);
            if (e.clientY - offset > 0) {
                this.classList.add('border-b-2', 'border-indigo-500');
                this.classList.remove('border-t-2');
            } else {
                this.classList.add('border-t-2', 'border-indigo-500');
                this.classList.remove('border-b-2');
            }
        });

        item.addEventListener('dragleave', function() {
            this.classList.remove('border-t-2', 'border-indigo-500', 'border-b-2');
        });

        item.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('border-t-2', 'border-indigo-500', 'border-b-2');
            if (this !== draggedItem && draggedItem) {
                const bounding = this.getBoundingClientRect();
                const offset = bounding.y + (bounding.height / 2);
                if (e.clientY - offset > 0) {
                    this.after(draggedItem);
                } else {
                    this.before(draggedItem);
                }
                saveOrderAndApply();
            }
        });
    });

    document.querySelectorAll('.column-toggle').forEach(cb => {
        cb.addEventListener('change', updateVisibility);
    });

    applyColumnOrderToTable(savedOrder);
    updateVisibility();
});

function saveOrderAndApply() {
    const newOrder = [...document.querySelectorAll('.drag-item')].map(el => el.dataset.key);
    localStorage.setItem('crm_column_order', JSON.stringify(newOrder));
    applyColumnOrderToTable(newOrder);
}

function applyColumnOrderToTable(orderArray) {
    const table = document.getElementById('applicationsTable');
    if (!table) return;

    const theadRow = table.querySelector('thead tr');
    const tbodyRows = table.querySelectorAll('tbody tr');

    orderArray.forEach(colKey => {
        const th = theadRow.querySelector(`th[data-col="${colKey}"]`);
        if (th) theadRow.appendChild(th);

        tbodyRows.forEach(tr => {
            const td = tr.querySelector(`td[data-col="${colKey}"]`);
            if (td) tr.appendChild(td);
        });
    });
}

function updateVisibility() {
    const visibleCols = [];
    document.querySelectorAll('.column-toggle').forEach(cb => {
        const colKey = cb.dataset.target;
        const elements = document.querySelectorAll(`[data-col="${colKey}"]`);

        if (cb.checked) {
            visibleCols.push(colKey);
            elements.forEach(el => el.style.display = '');
        } else {
            elements.forEach(el => el.style.display = 'none');
        }
    });
    localStorage.setItem('crm_visible_columns', JSON.stringify(visibleCols));
}

window.resetColumns = function() {
    localStorage.removeItem('crm_visible_columns');
    localStorage.removeItem('crm_column_order');
    location.reload();
};

function loadUnreadMessagesForManager() {
    pageApplicationIds.forEach(id => {
        fetch(`/application/${id}/unread-count`)
            .then(response => response.json())
            .then(data => {
                const badge = document.querySelector(`.unread-badge-manager-${id}`);
                const count = document.querySelector(`.unread-count-manager-${id}`);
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

loadUnreadMessagesForManager();
setInterval(loadUnreadMessagesForManager, 3000);
</script>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
