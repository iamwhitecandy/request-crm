<x-app-layout>
    <div class="py-6 bg-gray-100 min-h-screen flex flex-col justify-center sm:py-8">
        <div class="relative py-3 sm:max-w-xl sm:mx-auto">

            <div class="absolute inset-0 bg-gradient-to-r from-indigo-300 to-indigo-600 shadow-lg transform -skew-y-6 sm:skew-y-0 sm:-rotate-6 sm:rounded-3xl"></div>

            <div class="relative px-4 py-6 bg-white shadow-lg sm:rounded-3xl sm:p-10">
                <div class="max-w-md mx-auto">

                    <div class="flex flex-col items-center mb-5 space-y-3">
                        <div class="bg-indigo-600 p-3 rounded-full text-white shadow-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375h-2.625A3.375 3.375 0 004.125 5.625v12.75c0 1.864 1.511 3.375 3.375 3.375h12.75c1.864 0 3.375-1.511 3.375-3.375z" />
                            </svg>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900 tracking-tight">Новая заявка</h2>
                        <p class="text-gray-500 text-center text-sm">Заполните данные для подачи заявки</p>
                    </div>

                    @if(session('error'))
                        <div class="mb-4 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 shadow-sm">
                            {{ session('error') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('application.store') }}" enctype="multipart/form-data" class="divide-y divide-gray-200 space-y-4">
                        @csrf
                        <div class="py-4 text-sm leading-5 space-y-4 text-gray-700 sm:text-base sm:leading-6">

                            <div class="flex flex-col">
                                <label for="photo_path" class="leading-loose text-sm font-medium text-gray-700">Вложение (изображение)</label>
                                <input id="photo_path" class="px-4 py-2 border focus:ring-gray-500 focus:border-gray-900 w-full sm:text-sm border-gray-300 rounded-md focus:outline-none text-gray-600 bg-gray-50 cursor-pointer file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100" type="file" name="photo_path" required />
                                <x-input-error :messages="$errors->get('photo_path')" class="mt-2" />
                            </div>

                            <div class="flex flex-col">
                                <label for="type" class="leading-loose text-sm font-medium text-gray-700">Тип заявки</label>
                                <select id="type" name="type" class="px-4 py-2 border focus:ring-gray-500 focus:border-gray-900 w-full sm:text-sm border-gray-300 rounded-md focus:outline-none text-gray-600" required>
                                    <option value="Стандарт" {{ old('type') === 'Стандарт' ? 'selected' : '' }}>Стандарт</option>
                                    <option value="Приоритет" {{ old('type') === 'Приоритет' ? 'selected' : '' }}>Приоритет</option>
                                    <option value="Индивидуальная" {{ old('type') === 'Индивидуальная' ? 'selected' : '' }}>Индивидуальная</option>
                                </select>
                                <x-input-error :messages="$errors->get('type')" class="mt-2" />
                            </div>

                            <div class="flex flex-col">
                                <label for="full_name" class="leading-loose text-sm font-medium text-gray-700">ФИО</label>
                                <input id="full_name" type="text" name="full_name" value="{{ old('full_name') }}" class="px-4 py-2 border focus:ring-gray-500 focus:border-gray-900 w-full sm:text-sm border-gray-300 rounded-md focus:outline-none text-gray-600" required placeholder="Иванов Иван Иванович" />
                                <x-input-error :messages="$errors->get('full_name')" class="mt-2" />
                            </div>

                            <div class="flex flex-col">
                                <label for="client_code" class="leading-loose text-sm font-medium text-gray-700">Код клиента</label>
                                <input id="client_code" type="text" name="client_code" value="{{ old('client_code') }}" class="px-4 py-2 border focus:ring-gray-500 focus:border-gray-900 w-full sm:text-sm border-gray-300 rounded-md focus:outline-none text-gray-600" placeholder="CL-000123" />
                                <x-input-error :messages="$errors->get('client_code')" class="mt-2" />
                            </div>

                            <div class="flex flex-col">
                                <label for="phone" class="leading-loose text-sm font-medium text-gray-700">Номер телефона</label>
                                <div class="grid grid-cols-3 gap-2">
                                    <input id="country_code" list="country-code-list" type="text" name="country_code" value="{{ old('country_code', '+1') }}" class="px-3 py-2 border focus:ring-gray-500 focus:border-gray-900 sm:text-sm border-gray-300 rounded-md focus:outline-none text-gray-600" required placeholder="+1" />
                                    <datalist id="country-code-list">
                                        <option value="+1"></option>
                                        <option value="+30"></option>
                                        <option value="+31"></option>
                                        <option value="+32"></option>
                                        <option value="+33"></option>
                                        <option value="+34"></option>
                                        <option value="+36"></option>
                                        <option value="+39"></option>
                                        <option value="+40"></option>
                                        <option value="+41"></option>
                                        <option value="+43"></option>
                                        <option value="+44"></option>
                                        <option value="+45"></option>
                                        <option value="+46"></option>
                                        <option value="+47"></option>
                                        <option value="+48"></option>
                                        <option value="+49"></option>
                                        <option value="+351"></option>
                                        <option value="+352"></option>
                                        <option value="+353"></option>
                                        <option value="+354"></option>
                                        <option value="+355"></option>
                                        <option value="+356"></option>
                                        <option value="+357"></option>
                                        <option value="+358"></option>
                                        <option value="+359"></option>
                                        <option value="+370"></option>
                                        <option value="+371"></option>
                                        <option value="+372"></option>
                                        <option value="+373"></option>
                                        <option value="+374"></option>
                                        <option value="+375"></option>
                                        <option value="+376"></option>
                                        <option value="+377"></option>
                                        <option value="+378"></option>
                                        <option value="+380"></option>
                                        <option value="+381"></option>
                                        <option value="+382"></option>
                                        <option value="+385"></option>
                                        <option value="+386"></option>
                                        <option value="+387"></option>
                                        <option value="+389"></option>
                                        <option value="+420"></option>
                                        <option value="+421"></option>
                                        <option value="+423"></option>
                                        <option value="+7"></option>
                                        <option value="+90"></option>
                                        <option value="+994"></option>
                                        <option value="+995"></option>
                                    </datalist>
                                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="col-span-2 px-4 py-2 border focus:ring-gray-500 focus:border-gray-900 w-full sm:text-sm border-gray-300 rounded-md focus:outline-none text-gray-600" required placeholder="000 000 00 00" />
                                </div>
                                <x-input-error :messages="$errors->get('country_code')" class="mt-2" />
                                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                            </div>

                            <div class="flex flex-col">
                                <label for="telegram" class="leading-loose text-sm font-medium text-gray-700">Telegram</label>
                                <input id="telegram" type="text" name="telegram" value="{{ old('telegram') }}" class="px-4 py-2 border focus:ring-gray-500 focus:border-gray-900 w-full sm:text-sm border-gray-300 rounded-md focus:outline-none text-gray-600" placeholder="@username" />
                                <x-input-error :messages="$errors->get('telegram')" class="mt-2" />
                            </div>

                            <div class="flex flex-col">
                                <label for="contact_email" class="leading-loose text-sm font-medium text-gray-700">Контактный Email</label>
                                <input id="contact_email" type="email" name="contact_email" value="{{ old('contact_email') }}" class="px-4 py-2 border focus:ring-gray-500 focus:border-gray-900 w-full sm:text-sm border-gray-300 rounded-md focus:outline-none text-gray-600" placeholder="name@example.com" />
                                <x-input-error :messages="$errors->get('contact_email')" class="mt-2" />
                            </div>

                            <div class="flex flex-col">
                                <label for="subject" class="leading-loose text-sm font-medium text-gray-700">Тема заявки</label>
                                <input id="subject" type="text" name="subject" value="{{ old('subject') }}" class="px-4 py-2 border focus:ring-gray-500 focus:border-gray-900 w-full sm:text-sm border-gray-300 rounded-md focus:outline-none text-gray-600" required placeholder="Краткая тема обращения" />
                                <x-input-error :messages="$errors->get('subject')" class="mt-2" />
                            </div>

                        </div>
                        <div class="pt-4 flex items-center space-x-4">
                            <a href="{{ route('dashboard') }}" class="flex justify-center items-center w-full text-gray-900 px-4 py-3 rounded-md focus:outline-none hover:bg-gray-100 transition text-sm">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 mr-2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                                </svg>
                                Назад
                            </a>
                            <button type="submit" class="bg-indigo-600 flex justify-center items-center w-full text-white px-4 py-3 rounded-md focus:outline-none hover:bg-indigo-700 transition text-sm font-bold shadow-md">
                                Отправить заявку
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 ml-2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
