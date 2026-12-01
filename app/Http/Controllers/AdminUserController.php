<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function dashboard(Request $request): View
    {
        $validated = $request->validate([
            'stats_start' => ['nullable', 'date'],
            'stats_end' => ['nullable', 'date'],
            'stats_scope' => ['nullable', 'string', 'max:255'],
            'stats_mode' => ['nullable', 'string', 'in:day,month,applications'],
        ]);

        $statsStart = !empty($validated['stats_start'])
            ? Carbon::parse($validated['stats_start'])->startOfDay()
            : now()->startOfMonth()->startOfDay();
        $statsEnd = !empty($validated['stats_end'])
            ? Carbon::parse($validated['stats_end'])->endOfDay()
            : now()->endOfDay();
        $statsMode = $validated['stats_mode'] ?? 'day';
        $statsScopeRaw = $validated['stats_scope'] ?? 'all';
        $statsScope = $statsScopeRaw === 'all' ? 'all' : 'manager';
        $statsManager = str_starts_with($statsScopeRaw, 'mgr:') ? mb_substr($statsScopeRaw, 4) : '';

        $statsManagers = DB::table('manager_work_sessions as mws')
            ->join('users as u', 'u.id', '=', 'mws.user_id')
            ->select('u.name')
            ->distinct()
            ->orderBy('u.name')
            ->pluck('name');

        $periodExpr = $statsMode === 'month'
            ? "DATE_FORMAT(applications.created_at, '%Y-%m-01')"
            : 'DATE(applications.created_at)';

        $sessionSecondsExpr = "CASE 
            WHEN mws.paused_at IS NULL AND mws.started_at IS NOT NULL 
                THEN mws.seconds + GREATEST(TIMESTAMPDIFF(SECOND, mws.started_at, NOW()), 0)
            ELSE mws.seconds
        END";

        $statsRows = collect();
        $applicationRows = collect();
        $statsTotals = (object) [
            'total_count' => 0,
            'approved_count' => 0,
            'rejected_count' => 0,
            'active_count' => 0,
        ];

        $baseQuery = Application::query()->whereBetween('applications.created_at', [$statsStart, $statsEnd]);
        if ($statsScope === 'manager') {
            if (!empty($statsManager)) {
                $baseQuery->whereExists(function ($query) use ($statsManager) {
                    $query->select(DB::raw(1))
                        ->from('manager_work_sessions as mws_filter')
                        ->join('users as u_filter', 'u_filter.id', '=', 'mws_filter.user_id')
                        ->whereColumn('mws_filter.application_id', 'applications.id')
                        ->where('u_filter.name', $statsManager);
                });
            } else {
                $baseQuery->whereRaw('1 = 0');
            }
        }

        if ($statsMode !== 'applications') {
            $statsRows = (clone $baseQuery)
                ->selectRaw("{$periodExpr} as period_key")
                ->selectRaw('COUNT(*) as total_sum')
                ->selectRaw("SUM(CASE WHEN status = 'Одобрено' THEN 1 ELSE 0 END) as success_sum")
                ->selectRaw("SUM(CASE WHEN status = 'Отклонено' THEN 1 ELSE 0 END) as fail_sum")
                ->selectRaw("SUM(CASE WHEN status IN ('На рассмотрении', 'Особый') THEN 1 ELSE 0 END) as active_count")
                ->groupBy(DB::raw($periodExpr))
                ->orderBy('period_key')
                ->get();

            $processorsByPeriod = (clone $baseQuery)
                ->leftJoin('manager_work_sessions as mws', 'mws.application_id', '=', 'applications.id')
                ->selectRaw("{$periodExpr} as period_key")
                ->selectRaw('COUNT(DISTINCT mws.user_id) as processors_count')
                ->groupBy(DB::raw($periodExpr))
                ->pluck('processors_count', 'period_key');

            $daysByPeriod = (clone $baseQuery)
                ->selectRaw("{$periodExpr} as period_key")
                ->selectRaw('COUNT(DISTINCT DATE(applications.created_at)) as days_count')
                ->groupBy(DB::raw($periodExpr))
                ->pluck('days_count', 'period_key');

            $statsRows = $statsRows->map(function ($row) use ($processorsByPeriod, $daysByPeriod, $statsScope, $statsMode) {
                if ($statsScope === 'manager') {
                    // In individual monthly mode, average by active days in that month.
                    $divisor = $statsMode === 'month'
                        ? (int) ($daysByPeriod[$row->period_key] ?? 0)
                        : 1;
                } else {
                    $divisor = (int) ($processorsByPeriod[$row->period_key] ?? 0);
                }
                if ($divisor <= 0) {
                    $row->total_avg = 0.0;
                    $row->success_avg = 0.0;
                    $row->fail_avg = 0.0;
                    $row->avg_time_seconds = 0.0;
                    return $row;
                }

                $row->total_avg = round(((int) $row->total_sum) / $divisor, 1);
                $row->success_avg = round(((int) $row->success_sum) / $divisor, 1);
                $row->fail_avg = round(((int) $row->fail_sum) / $divisor, 1);
                $row->avg_time_seconds = 0.0;
                return $row;
            });

            $timeByPeriodQuery = (clone $baseQuery)
                ->leftJoin('manager_work_sessions as mws', 'mws.application_id', '=', 'applications.id')
                ->leftJoin('users as ws_users', 'ws_users.id', '=', 'mws.user_id')
                ->selectRaw("{$periodExpr} as period_key")
                ->selectRaw('COUNT(DISTINCT applications.id) as applications_count');

            if ($statsScope === 'manager' && !empty($statsManager)) {
                $timeByPeriodQuery->selectRaw("SUM(CASE WHEN ws_users.name = ? THEN {$sessionSecondsExpr} ELSE 0 END) as time_sum_seconds", [$statsManager]);
            } else {
                $timeByPeriodQuery->selectRaw("SUM({$sessionSecondsExpr}) as time_sum_seconds");
            }

            $timeByPeriod = $timeByPeriodQuery
                ->groupBy(DB::raw($periodExpr))
                ->get()
                ->keyBy('period_key');

            $statsRows = $statsRows->map(function ($row) use ($timeByPeriod) {
                $timeRow = $timeByPeriod[$row->period_key] ?? null;
                $appsCount = (int) ($timeRow->applications_count ?? 0);
                $timeSum = (float) ($timeRow->time_sum_seconds ?? 0);
                $row->avg_time_seconds = $appsCount > 0 ? ($timeSum / $appsCount) : 0.0;
                return $row;
            });
        } else {
            $applicationRowsQuery = (clone $baseQuery)
                ->leftJoin('manager_work_sessions as mws', 'mws.application_id', '=', 'applications.id')
                ->leftJoin('users as ws_users', 'ws_users.id', '=', 'mws.user_id')
                ->select('applications.id', 'applications.created_at', 'applications.full_name', 'applications.phone', 'applications.status', 'applications.manager');

            if ($statsScope === 'manager' && !empty($statsManager)) {
                $applicationRowsQuery->selectRaw("SUM(CASE WHEN ws_users.name = ? THEN {$sessionSecondsExpr} ELSE 0 END) as processing_seconds", [$statsManager]);
            } else {
                $applicationRowsQuery->selectRaw("SUM({$sessionSecondsExpr}) as processing_seconds");
            }

            $applicationRows = $applicationRowsQuery
                ->groupBy(
                    'applications.id',
                    'applications.created_at',
                    'applications.full_name',
                    'applications.phone',
                    'applications.status',
                    'applications.manager'
                )
                ->orderByDesc('applications.created_at')
                ->limit(300)
                ->get();

            $appIds = $applicationRows->pluck('id')->all();
            if (!empty($appIds)) {
                $perManagerTimeQuery = DB::table('manager_work_sessions as mws')
                    ->join('users as u', 'u.id', '=', 'mws.user_id')
                    ->selectRaw('mws.application_id, u.name as manager_name')
                    ->selectRaw("SUM({$sessionSecondsExpr}) as seconds_sum")
                    ->whereIn('mws.application_id', $appIds)
                    ->groupBy('mws.application_id', 'u.id', 'u.name')
                    ->orderBy('u.name');

                if ($statsScope === 'manager' && !empty($statsManager)) {
                    $perManagerTimeQuery->where('u.name', $statsManager);
                }

                $perManagerTime = $perManagerTimeQuery
                    ->get()
                    ->groupBy('application_id')
                    ->map(function ($rows) {
                        return $rows->map(function ($row) {
                            $seconds = max(0, (int) round((float) $row->seconds_sum));
                            $h = intdiv($seconds, 3600);
                            $m = intdiv($seconds % 3600, 60);
                            $s = $seconds % 60;
                            return $row->manager_name . ' ' . sprintf('%02d:%02d:%02d', $h, $m, $s);
                        })->implode(', ');
                    });

                $applicationRows = $applicationRows->map(function ($row) use ($perManagerTime) {
                    $row->manager_times = $perManagerTime[$row->id] ?? '—';
                    return $row;
                });
            }
        }

        $statsTotals = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw("SUM(CASE WHEN status = 'Одобрено' THEN 1 ELSE 0 END) as approved_count")
            ->selectRaw("SUM(CASE WHEN status = 'Отклонено' THEN 1 ELSE 0 END) as rejected_count")
            ->selectRaw("SUM(CASE WHEN status IN ('На рассмотрении', 'Особый') THEN 1 ELSE 0 END) as active_count")
            ->first();

        return view('admin.panel', [
            'usersCount' => User::count(),
            'managersCount' => User::where('is_manager', true)->count(),
            'adminsCount' => User::where('is_admin', true)->count(),
            'statsStart' => $statsStart,
            'statsEnd' => $statsEnd,
            'statsMode' => $statsMode,
            'statsScope' => $statsScope,
            'statsManager' => $statsManager,
            'statsManagers' => $statsManagers,
            'statsRows' => $statsRows,
            'applicationRows' => $applicationRows,
            'statsTotals' => $statsTotals,
        ]);
    }

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $users = User::query()
            ->when(!empty($validated['search']), function ($query) use ($validated) {
                $search = (string) $validated['search'];
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'is_manager' => ['nullable', 'boolean'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_manager' => (bool) ($validated['is_manager'] ?? false),
            'is_admin' => false,
        ]);

        return back()->with('status', 'Пользователь создан.');
    }

    public function updateManager(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'is_manager' => ['required', 'boolean'],
        ]);

        $user->update([
            'is_manager' => (bool) $validated['is_manager'],
        ]);

        return back()->with('status', 'Статус менеджера обновлён.');
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', "Пароль пользователя {$user->name} обновлён.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors([
                'delete' => 'Нельзя удалить собственный аккаунт.',
            ]);
        }

        if ($user->is_admin) {
            return back()->withErrors([
                'delete' => 'Нельзя удалить другого администратора через панель.',
            ]);
        }

        $user->delete();

        return back()->with('status', 'Пользователь удалён.');
    }
}
