<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ManagerWorkSession;
use App\Services\GoogleSheetsExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function create()
    {
        return view('application.create');
    }

    public function store(Request $request, GoogleSheetsExporter $exporter)
    {
        $validated = $request->validate([
            'type' => 'required|string|in:Стандарт,Приоритет,Индивидуальная',
            'full_name' => 'required|string|max:255',
            'client_code' => 'nullable|string|max:50',
            'country_code' => ['required', 'string', 'max:6', 'regex:/^\+?\d{1,5}$/'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9\s\-\(\)]+$/'],
            'telegram' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'subject' => 'required|string|max:255',
            'photo_path' => 'required|image|max:10240',
        ]);

        $clientCode = trim((string) ($validated['client_code'] ?? ''));

        if ($clientCode !== '') {
            try {
                if ($exporter->isClientCodeRejected($clientCode)) {
                    return back()
                        ->withInput()
                        ->with('error', 'Извините, не можем принять эту заявку.');
                }
            } catch (\Throwable $exception) {
                Log::warning('Client code check in rejection sheet failed', [
                    'user_id' => $request->user()?->id,
                    'client_code' => $clientCode,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($request->hasFile('photo_path')) {
            $validated['photo_path'] = $request->file('photo_path')->store('photos', 'public');
        }

        $countryDigits = preg_replace('/\D+/', '', (string) $validated['country_code']);
        $phoneDigits = preg_replace('/\D+/', '', (string) $validated['phone']);

        // Store normalized phone as digits only (without "+").
        $validated['phone'] = $countryDigits.$phoneDigits;
        unset($validated['country_code']);

        // Avoid relying on DB-level default text encoding for status.
        $validated['status'] = 'На рассмотрении';

        $request->user()->applications()->create($validated);

        return redirect()->route('dashboard');
    }

    public function show(Application $application)
    {
        if ($application->user_id !== auth()->id() && !auth()->user()->is_manager) {
            abort(403);
        }

        $application->load('messages.user');

        $isManager = auth()->user()->is_manager;
        $unreadCount = $isManager
            ? $application->messages()->where('read_by_manager', false)->count()
            : $application->messages()->where('read_by_user', false)->count();

        $mySession = null;
        $allSessions = collect();
        if ($isManager) {
            $allSessions = ManagerWorkSession::with('user')
                ->where('application_id', $application->id)
                ->get();
            $mySession = $allSessions->firstWhere('user_id', auth()->id());
        }

        return view('application.show', compact('application', 'unreadCount', 'mySession', 'allSessions'));
    }

    public function sendMessage(Request $request, Application $application)
    {
        $request->validate([
            'body' => 'nullable|string|max:1000|required_without:photo',
            'photo' => 'nullable|image|max:10240|required_without:body',
        ]);

        if ($application->user_id !== auth()->id() && !auth()->user()->is_manager) {
            abort(403);
        }

        $isManager = auth()->user()->is_manager;
        $photoPath = null;

        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('message-photos', 'public');
        }

        $body = trim((string) $request->input('body', ''));

        $application->messages()->create([
            'user_id' => auth()->id(),
            'body' => $body,
            'photo_path' => $photoPath,
            'read_by_manager' => $isManager,
            'read_by_user' => !$isManager,
        ]);

        return response()->json(['status' => 'success']);
    }

    public function update(Request $request, Application $application)
    {
        if (!auth()->user()->is_manager) {
            abort(403);
        }

        $now = now();
        $serviceTierOptions = ['Базовый', 'Стандарт', 'Бизнес', 'Премиум', 'Корпоративный'];

        if (!empty($application->service_tier) && !in_array($application->service_tier, $serviceTierOptions, true)) {
            $serviceTierOptions[] = $application->service_tier;
        }

        $data = $request->validate([
            'status' => ['required', 'string', Rule::in(['На рассмотрении', 'Одобрено', 'Отклонено', 'Особый'])],
            'full_name' => ['nullable', 'string', 'max:255'],
            'client_code' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
            'telegram' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'source_channel' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'external_ref' => ['nullable', 'string', 'max:255'],
            'service_tier' => ['nullable', 'string', 'max:255', Rule::in($serviceTierOptions)],
            'region' => ['nullable', 'string', 'max:255'],
            'budget_limit' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'secondary_email' => ['nullable', 'email', 'max:255'],
            'batch_code' => ['nullable', 'string', 'max:100'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'external_url' => ['nullable', 'url', 'max:2048'],
            'stage' => ['nullable', 'string', 'max:255'],
            'payment_status' => ['nullable', 'string', 'max:100'],
            'price' => ['nullable', 'string', 'max:50'],
            'currency' => ['nullable', 'string', 'max:20'],
            'additional_info' => ['nullable', 'string', 'max:5000'],
        ]);

        $data['manager'] = auth()->user()->name;
        $data['stage_date'] = $now->format('d.m.Y');
        $data['processed_date'] = $now->format('d.m.Y');
        $data['processed_time'] = $now->format('H:i');

        // Auto-close active work sessions when an application reaches a final status.
        if (in_array($data['status'], ['Одобрено', 'Отклонено'], true)) {
            ManagerWorkSession::where('application_id', $application->id)
                ->whereNull('paused_at')
                ->whereNotNull('started_at')
                ->get()
                ->each(function ($session) use ($now) {
                    $session->seconds = (int) $session->seconds + max(0, $now->getTimestamp() - $session->started_at->getTimestamp());
                    $session->paused_at = $now;
                    $session->save();
                });
        }

        $application->update($data);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Данные заявки успешно обновлены.',
            ]);
        }

        return back()->with('success', 'Данные заявки успешно обновлены.');
    }

    public function getMessages(Application $application)
    {
        if ($application->user_id !== auth()->id() && !auth()->user()->is_manager) {
            abort(403);
        }

        $application->load([
            'messages' => fn ($query) => $query->with('user')->orderBy('created_at'),
        ]);

        return view('application.partials.messages', compact('application'));
    }

    public function getUnreadCount(Application $application)
    {
        if ($application->user_id !== auth()->id() && !auth()->user()->is_manager) {
            abort(403);
        }

        $isManager = auth()->user()->is_manager;
        $unreadCount = $isManager
            ? $application->messages()->where('read_by_manager', false)->count()
            : $application->messages()->where('read_by_user', false)->count();

        return response()->json(['unread_count' => $unreadCount]);
    }

    public function markAsRead(Application $application)
    {
        if ($application->user_id !== auth()->id() && !auth()->user()->is_manager) {
            abort(403);
        }

        $isManager = auth()->user()->is_manager;

        if ($isManager) {
            $application->messages()
                ->where('read_by_manager', false)
                ->update(['read_by_manager' => true]);
        } else {
            $application->messages()
                ->where('read_by_user', false)
                ->update(['read_by_user' => true]);
        }

        return response()->json(['status' => 'ok']);
    }

    public function exportToSheet(Application $application, GoogleSheetsExporter $exporter)
    {
        if (!auth()->user()->is_manager) {
            abort(403);
        }

        $now = now();

        $application->manager = auth()->user()->name;
        $application->stage_date = $now->format('d.m.Y');
        $application->processed_date = $now->format('d.m.Y');
        $application->processed_time = $now->format('H:i');

        if (!$application->sheet_exported_at) {
            if (empty($application->first_manager)) {
                $application->first_manager = auth()->user()->name;
            }

            if (empty($application->first_time)) {
                $application->first_time = $now->format('d.m.Y H:i');
            }
        }

        $application->save();

        try {
            $action = $exporter->appendApplication($application);
        } catch (\Throwable $exception) {
            Log::error('Google Sheets export failed', [
                'application_id' => $application->id,
                'user_id' => auth()->id(),
                'error' => $exception->getMessage(),
            ]);

            return back()->with('error', 'Не удалось выгрузить в Google Sheets. Проверьте настройки и попробуйте снова.');
        }

        $application->sheet_exported_at = now();
        $application->sheet_exported_by = auth()->id();
        $application->save();

        $message = $action === 'updated'
            ? 'Заявка найдена по коду клиента и обновлена в Google Sheets.'
            : 'Заявка добавлена в Google Sheets.';

        return back()->with('success', $message);
    }
}
