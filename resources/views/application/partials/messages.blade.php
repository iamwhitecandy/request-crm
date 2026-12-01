                        @if($application->messages->isEmpty())
                            <p class="text-center text-gray-400 my-auto">Напишите первое сообщение...</p>
                        @else
                            @foreach($application->messages as $message)
                                @php
                                    $viewerIsManager = auth()->user()->is_manager;
                                    $isOwnMessage = $message->user_id === auth()->id();
                                    $isUserMessage = $message->user_id === $application->user_id;
                                    $isManagerMessage = !$isUserMessage;
                                    $authorLabel = $isUserMessage
                                        ? 'Пользователь'
                                        : ($viewerIsManager
                                            ? 'Менеджер' . ($message->user ? ': ' . $message->user->name : '')
                                            : 'Менеджер');
                                @endphp

                                <div class="flex {{ $isOwnMessage ? 'justify-end' : 'justify-start' }}">
                                    <div class="{{ $isOwnMessage ? 'bg-indigo-600 text-white rounded-tr-none' : ($isManagerMessage ? 'bg-amber-50 border border-amber-200 text-amber-900 rounded-tl-none' : 'bg-white border border-gray-200 text-gray-800 rounded-tl-none') }} p-3 rounded-lg shadow-sm max-w-xs text-sm">
                                        <p class="text-[11px] font-semibold mb-1 {{ $isOwnMessage ? 'text-indigo-200' : ($isManagerMessage ? 'text-amber-700' : 'text-gray-500') }}">{{ $authorLabel }}</p>

                                        @if($message->photo_path)
                                            <a href="{{ asset('storage/' . $message->photo_path) }}" target="_blank" rel="noopener noreferrer">
                                                <img src="{{ asset('storage/' . $message->photo_path) }}" alt="Вложенное фото" class="rounded-md mb-2 max-h-64 w-auto">
                                            </a>
                                            <p class="text-xs {{ $isOwnMessage ? 'text-indigo-200' : ($isManagerMessage ? 'text-amber-700' : 'text-gray-500') }} mb-1">Прикреплено фото</p>
                                        @endif

                                        @if(trim($message->body) !== '')
                                            <p>{{ $message->body }}</p>
                                        @endif

                                        <span class="text-xs {{ $isOwnMessage ? 'text-indigo-200' : ($isManagerMessage ? 'text-amber-700' : 'text-gray-400') }} mt-1 block text-right">
                                            {{ $message->created_at->format('H:i') }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        @endif