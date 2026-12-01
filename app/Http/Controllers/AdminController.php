<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ManagerWorkSession;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $allowedSorts = ['id', 'created_at', 'full_name', 'status', 'manager', 'price', 'processed_date'];

        $validated = $request->validate([
            'status' => ['nullable', 'string', 'max:100'],
            'manager' => ['nullable', 'string', 'max:255'],
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'string', Rule::in($allowedSorts)],
            'dir' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ]);

        $query = Application::query();

        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (!empty($validated['manager'])) {
            $query->where('manager', 'like', '%'.$validated['manager'].'%');
        }

        if (!empty($validated['search'])) {
            $search = $validated['search'];
            $query->where(function ($q) use ($search) {
                $q->where('phone', 'like', '%'.$search.'%')
                    ->orWhere('client_code', 'like', '%'.$search.'%')
                    ->orWhere('full_name', 'like', '%'.$search.'%');
            });
        }

        $sortField = $validated['sort'] ?? 'created_at';
        $sortDir = $validated['dir'] ?? 'desc';

        if (in_array($sortField, $allowedSorts, true)) {
            $query->orderBy($sortField, $sortDir);
        }

        $applications = $query->paginate(20)->withQueryString();

        $appIds = $applications->pluck('id');
        $activeSessions = ManagerWorkSession::with('user')
            ->whereIn('application_id', $appIds)
            ->whereNotNull('started_at')
            ->get()
            ->groupBy('application_id');

        return view('admin.dashboard', compact('applications', 'activeSessions'));
    }
}
