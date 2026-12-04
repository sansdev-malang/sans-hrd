<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\CentralEmployee;
use App\Models\SchoolUnit;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    /**
     * Terima 1-Click SSO login bertanda tangan HMAC dari SAANS Unit (PAUD/SD/SMP)
     * menuju Portal Pimpinan di sans-hrd.
     */
    public function login(Request $request)
    {
        $data = (string) $request->query('data', '');
        $signature = (string) $request->query('signature', '');

        if ($data === '' || $signature === '') {
            abort(403, 'Token SSO tidak lengkap.');
        }

        $secret = (string) Setting::get('sso_hrd_secret', env('SSO_HRD_SECRET_KEY', 'sans_hrd_leadership_sso_2026'));
        $expectedSig = hash_hmac('sha256', $data, $secret);

        if (! hash_equals($expectedSig, $signature)) {
            abort(403, 'Signature SSO tidak valid.');
        }

        $payload = json_decode(base64_decode($data, true) ?: '', true);
        if (! is_array($payload)) {
            abort(403, 'Payload SSO tidak valid.');
        }

        $timestamp = (int) ($payload['timestamp'] ?? 0);
        if (abs(time() - $timestamp) > 120) {
            abort(403, 'Sesi SSO sudah kedaluwarsa. Silakan klik ulang dari SIM Unit.');
        }

        $role = (string) ($payload['role'] ?? '');
        if (! in_array($role, array_merge(User::LEADERSHIP_ROLES, ['super_admin', 'hrd']), true)) {
            abort(403, 'Role Anda tidak memiliki akses ke Portal HRD.');
        }

        $unitCode = strtolower(trim((string) ($payload['unit'] ?? '')));
        $unit = null;
        if ($unitCode !== '') {
            $unit = SchoolUnit::external()
                ->where(function ($q) use ($unitCode) {
                    $q->where('code', $unitCode)
                      ->orWhereRaw('LOWER(name) LIKE ?', ["%{$unitCode}%"]);
                })
                ->first();
        }

        $remoteEmployeeId = ! empty($payload['employee_id']) ? (int) $payload['employee_id'] : null;
        $email = trim((string) ($payload['email'] ?? ''));
        $name = trim((string) ($payload['name'] ?? 'Pimpinan'));

        if ($email === '') {
            abort(403, 'Email pengguna SSO tidak tersedia.');
        }

        $centralMatch = null;
        if ($unit && $remoteEmployeeId) {
            $centralMatch = CentralEmployee::where('linked_school_unit_id', $unit->id)
                ->where('linked_employee_id', $remoteEmployeeId)
                ->first();
        }

        $user = User::where('email', $email)->first();
        if (! $user && $unit && $remoteEmployeeId) {
            $user = User::where('linked_school_unit_id', $unit->id)
                ->where('linked_employee_id', $remoteEmployeeId)
                ->first();
        }

        if (! $user) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make(Str::random(32)),
                'role' => $role,
                'central_employee_id' => $centralMatch?->id,
                'linked_school_unit_id' => $unit?->id,
                'linked_employee_id' => $remoteEmployeeId,
            ]);
        } else {
            $updates = [
                'name' => $name ?: $user->name,
                'linked_school_unit_id' => $unit?->id ?? $user->linked_school_unit_id,
                'linked_employee_id' => $remoteEmployeeId ?? $user->linked_employee_id,
            ];
            if ($centralMatch) {
                $updates['central_employee_id'] = $centralMatch->id;
            }
            // Jangan turunkan hak akses admin HRD jika kebetulan login via unit
            if (! in_array($user->role, ['super_admin', 'hrd'], true)) {
                $updates['role'] = $role;
            }
            $user->update($updates);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $user->isLeadership()
            ? redirect()->route('pimpinan.dashboard')
            : redirect()->route('dashboard');
    }
}
