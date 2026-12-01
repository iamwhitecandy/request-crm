<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ManagerWorkSession;
use Illuminate\Http\Request;

class WorkSessionController extends Controller
{
    private const ACTIVE_STATUSES = ['На рассмотрении', 'Особый'];

    public function start(Application $application)
    {
        if (!in_array($application->status, self::ACTIVE_STATUSES, true)) {
            return response()->json(['error' => 'Анкета закрыта для обработки'], 422);
        }

        $session = ManagerWorkSession::firstOrNew([
            'application_id' => $application->id,
            'user_id'        => auth()->id(),
        ]);

        // Already active — return current state without changes
        if ($session->exists && $session->paused_at === null) {
            return response()->json($this->sessionState($session));
        }

        $now = now();
        $session->started_at   = $now;
        $session->paused_at    = null;
        $session->last_ping_at = $now;
        $session->save();

        return response()->json($this->sessionState($session));
    }

    public function pause(Application $application)
    {
        $session = ManagerWorkSession::where('application_id', $application->id)
            ->where('user_id', auth()->id())
            ->whereNull('paused_at')
            ->first();

        if (!$session) {
            return response()->json(['error' => 'Нет активной сессии'], 422);
        }

        $now = now();
        $session->seconds  = (int) $session->seconds + max(0, $now->getTimestamp() - $session->started_at->getTimestamp());
        $session->paused_at = $now;
        $session->save();

        return response()->json($this->sessionState($session));
    }

    public function ping(Application $application)
    {
        $session = ManagerWorkSession::where('application_id', $application->id)
            ->where('user_id', auth()->id())
            ->whereNull('paused_at')
            ->first();

        if (!$session) {
            return response()->json(['active' => false]);
        }

        $session->last_ping_at = now();
        $session->save();

        return response()->json([
            'active'        => true,
            'total_seconds' => $session->total_seconds,
        ]);
    }

    public function board()
    {
        $userId = auth()->id();

        $applications = Application::whereHas('workSessions', fn ($q) => $q->where('user_id', $userId))
            ->whereNotIn('status', ['Одобрено', 'Отклонено'])
            ->latest()
            ->get();

        $sessions = ManagerWorkSession::where('user_id', $userId)
            ->whereIn('application_id', $applications->pluck('id'))
            ->get()
            ->keyBy('application_id');

        return view('manager.board', compact('applications', 'sessions'));
    }

    private function sessionState(ManagerWorkSession $session): array
    {
        return [
            'active'        => $session->paused_at === null,
            'total_seconds' => $session->total_seconds,
            'started_at'    => $session->started_at?->toIso8601String(),
            'seconds'       => (int) $session->seconds,
        ];
    }
}
