<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\User;
use App\Services\AccessLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DeviceAdminController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['username' => ['nullable', 'string', 'max:255']]);
        $member = $request->filled('username')
            ? User::where('username', $request->input('username'))
                ->where('is_admin', false)->first(['id', 'username', 'email_verified_at'])
            : null;

        $devices = Device::orderBy('code')->paginate(20, ['id', 'name', 'code'])->withQueryString();

        return view('admin', [
            'member' => $member,
            'devices' => $devices,
            'granted' => $member?->devices()->whereKey($devices->getCollection()->modelKeys())
                ->pluck('devices.id')->all() ?? [],
            'events' => DB::table('access_events')->latest('id')->limit(20)
                ->get(['created_at', 'actor_id', 'action', 'user_id', 'device_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:'.Device::CODE, 'unique:devices'],
            'name' => ['required', 'string', 'max:100'],
        ]);
        DB::transaction(function () use ($data, $request) {
            AccessLog::record($request->user(), 'device.created', null, Device::create($data));
        });

        return back()->with('status', 'Perangkat ditambahkan.');
    }

    public function access(Request $request, Device $device, User $member): RedirectResponse
    {
        $grant = $request->isMethod('put');
        DB::transaction(function () use ($request, $device, $member, $grant) {
            $target = User::lockForUpdate()->findOrFail($member->id);
            abort_if($target->is_admin || ($grant && ! $target->hasVerifiedEmail()), 422);
            if ($grant) {
                $changed = $target->devices()->syncWithoutDetaching([$device->id])['attached'];
            } else {
                $changed = $target->devices()->detach($device->id);
            }
            if ($changed) {
                AccessLog::record($request->user(), $grant ? 'access.granted' : 'access.revoked', $target, $device);
            }
        }, 3);

        return back()->with('status', $grant ? 'Akses diberikan.' : 'Akses dicabut.');
    }
}
