<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Share pending leaves with header & mobile shell components
        view()->composer(['partials.admin.header', 'layouts.mobile', 'mobile.menu', 'mobile.dashboard'], function ($view) {
            if (Auth::check()) {
                $user = Auth::user();
                
                if (in_array($user->role, ['super_admin', 'hrd'])) {
                    // Pull leave requests if not pulled in the last 10 seconds
                    $cacheKey = 'last_leave_pull_time';
                    $lastPull = cache($cacheKey);
                    if (!$lastPull || (time() - $lastPull) > 10) {
                        try {
                            app(\App\Http\Controllers\LeaveApprovalController::class)->pullLeaveRequestsFromUnits();
                            cache([$cacheKey => time()]);
                        } catch (\Exception $e) {
                            // Ignore exception to prevent page crash on unit network error
                        }
                    }

                    $cookieName = 'read_leave_ids_' . $user->id;
                    $readIds = request()->cookie($cookieName);
                    $readIds = $readIds ? json_decode($readIds, true) : [];
                    if (!is_array($readIds)) {
                        $readIds = [];
                    }
                    if (request()->has('read_id')) {
                        $readIds[] = (int) request()->input('read_id');
                    }
                    if (request()->has('clear_all')) {
                        $recentIds = \App\Models\LeaveRequest::where('created_at', '>=', now()->subDays(3))->pluck('id')->toArray();
                        $readIds = array_merge($readIds, $recentIds);
                    }
                    $pendingLeavesQuery = \App\Models\LeaveRequest::where('created_at', '>=', now()->subDays(3))
                        ->whereNotIn('id', $readIds);
                    $pendingLeavesCount = (clone $pendingLeavesQuery)->count();
                    $pendingLeaves = $pendingLeavesQuery->latest()->limit(5)->get();
                    
                    try {
                        $employees = (new \App\Services\SchoolUnitService)->getSdEmployees();
                        $employeeMap = collect($employees)->keyBy(function ($item) {
                            return $item['unit_id'] . '-' . $item['id'];
                        })->toArray();

                        foreach ($pendingLeaves as $leave) {
                            $leave->type = $leave->type_name;
                            $key = $leave->school_unit_id . '-' . $leave->employee_id;
                            if (isset($employeeMap[$key])) {
                                $leave->employee_name = $employeeMap[$key]['name'];
                            } else {
                                $leave->employee_name = 'Pegawai #' . $leave->employee_id;
                            }
                        }
                    } catch (\Exception $e) {
                        foreach ($pendingLeaves as $leave) {
                            $leave->employee_name = 'Pegawai #' . $leave->employee_id;
                            $leave->type = $leave->type_name;
                        }
                    }
                    
                    $view->with(compact('pendingLeaves', 'pendingLeavesCount'));
                } elseif ($user->isLeadership()) {
                    $readKey = 'lead_read_notifs_' . $user->id;
                    $readTokens = \Illuminate\Support\Facades\Cache::get($readKey);
                    if ($readTokens === null) {
                        $raw = \App\Models\Setting::get($readKey);
                        $readTokens = $raw ? json_decode($raw, true) : [];
                        \Illuminate\Support\Facades\Cache::forever($readKey, is_array($readTokens) ? $readTokens : []);
                    }
                    $readTokens = is_array($readTokens) ? $readTokens : [];

                    $pairs = [];
                    if ($user->central_employee_id) {
                        $ce = \App\Models\CentralEmployee::find($user->central_employee_id);
                        if ($ce) {
                            if ($ce->school_unit_id) {
                                $pairs[] = [(int) $ce->school_unit_id, (int) $ce->id];
                            }
                            if ($ce->linked_school_unit_id && $ce->linked_employee_id) {
                                $pairs[] = [(int) $ce->linked_school_unit_id, (int) $ce->linked_employee_id];
                            }
                        }
                    }
                    if ($user->linked_school_unit_id && $user->linked_employee_id) {
                        $pairs[] = [(int) $user->linked_school_unit_id, (int) $user->linked_employee_id];
                    }

                    $myNotifications = collect();
                    if (!empty($pairs)) {
                        $readLeaveIds = collect($readTokens)
                            ->filter(fn ($t) => str_starts_with((string) $t, 'L:'))
                            ->map(fn ($t) => (int) substr((string) $t, 2))
                            ->all();

                        $myNotifications = \App\Models\LeaveRequest::where('updated_at', '>=', now()->subDays(7))
                            ->when(!empty($readLeaveIds), fn ($q) => $q->whereNotIn('id', $readLeaveIds))
                            ->where(function ($q) use ($pairs) {
                                foreach ($pairs as [$uId, $eId]) {
                                    $q->orWhere(fn ($sub) => $sub->where('school_unit_id', $uId)->where('employee_id', $eId));
                                }
                            })
                            ->latest('updated_at')
                            ->limit(5)
                            ->get();
                    }

                    $readAnnIds = collect($readTokens)
                        ->filter(fn ($t) => str_starts_with((string) $t, 'A:'))
                        ->map(fn ($t) => (int) substr((string) $t, 2))
                        ->all();

                    $leadAnnouncements = \App\Models\Announcement::where('is_active', true)
                        ->where('created_at', '>=', now()->subDays(14))
                        ->when(!empty($readAnnIds), fn ($q) => $q->whereNotIn('id', $readAnnIds))
                        ->latest('publish_date')
                        ->latest('created_at')
                        ->limit(5)
                        ->get();

                    $leadNotifCount = $myNotifications->count() + $leadAnnouncements->count();
                    $view->with(compact('myNotifications', 'leadAnnouncements', 'leadNotifCount'));
                }
            }
        });
    }
}
