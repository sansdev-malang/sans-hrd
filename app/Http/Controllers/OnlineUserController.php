<?php

namespace App\Http\Controllers;

use App\Services\OnlineUserMonitorService;
use Illuminate\Http\Request;

class OnlineUserController extends Controller
{
    public function __construct(protected OnlineUserMonitorService $monitorService) {}

    private function ensureSuperAdmin(): void
    {
        abort_unless(auth()->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang berhak memantau pengguna online.');
    }

    public function index(Request $request)
    {
        $this->ensureSuperAdmin();

        $allowedWindows = [
            5 => '5 Mnt',
            15 => '15 Mnt',
            30 => '30 Mnt',
            60 => '1 Jam',
            1440 => '24 Jam',
        ];

        $minutes = (int) $request->query('minutes', 5);
        if (! array_key_exists($minutes, $allowedWindows)) {
            $minutes = 5;
        }

        $unitFilter = trim((string) $request->query('unit', 'all')) ?: 'all';
        $search = trim((string) $request->query('search', ''));

        $isAjax = $request->wantsJson() || $request->boolean('ajax');

        $payload = $this->monitorService->fetchOnlineSessions(
            $minutes,
            $isAjax ? $unitFilter : 'all',
            $isAjax ? $search : null,
            session()->getId()
        );

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'minutes' => $minutes,
                'unit' => $unitFilter,
                'search' => $search,
                'data' => $payload,
            ]);
        }

        return mobile_view('online-users.index', [
            'sessions' => $payload['sessions'],
            'unitSummaries' => $payload['unitSummaries'],
            'stats' => $payload['stats'],
            'minutes' => $minutes,
            'allowedWindows' => $allowedWindows,
            'unitFilter' => $unitFilter,
            'search' => $search,
        ]);
    }

    public function forceLogout(Request $request)
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'unit_key' => 'required|string|max:50',
            'session_id' => 'nullable|string|max:120',
            'user_id' => 'nullable|integer',
        ]);

        $result = $this->monitorService->forceLogout(
            $validated['unit_key'],
            (string) ($validated['session_id'] ?? ''),
            (int) ($validated['user_id'] ?? 0),
            session()->getId()
        );

        return redirect()
            ->route('online-users.index', array_filter([
                'minutes' => $request->input('minutes'),
                'unit' => $request->input('unit'),
                'search' => $request->input('search'),
            ], fn ($v) => $v !== null && $v !== ''))
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
