<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MonitorController extends Controller
{
    private const OPTIONS = 15;

    /** @return Builder<Device> */
    private function devices(Request $request): Builder
    {
        return Device::accessibleTo($request->user())
            ->select(['devices.id', 'devices.name', 'devices.code'])
            ->orderBy('devices.name')->orderBy('devices.id');
    }

    public function __invoke(Request $request): View
    {
        $request->validate(['device_id' => ['sometimes', 'integer', 'min:1']]);
        $devices = $this->devices($request)->limit(self::OPTIONS + 1)->get();
        $searchable = $devices->count() > self::OPTIONS;
        $id = $request->integer('device_id', (int) $request->session()->get('monitor.device'));
        $active = $id ? $devices->find($id) : null;
        if ($id && ! $active && $searchable) {
            $active = $this->devices($request)->find($id);
        }
        abort_if($request->has('device_id') && ! $active, 403);
        $active ??= $devices->first();
        $request->session()->put('monitor.device', $active?->id);

        $context = $request->session()->remember(
            'monitor.context.'.$request->user()->getKey(), fn () => (string) Str::uuid()
        );

        return view('monitor', [
            'context' => $context,
            'devices' => $devices, 'searchable' => $searchable,
            'active' => $active, 'page' => $request->route()->getName(),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = '%'.addcslashes($request->input('q') ?? '', '\\%_').'%';
        $devices = $this->devices($request)->where(fn (Builder $query) => $query
            ->where('devices.name', 'like', $term)->orWhere('devices.code', 'like', $term));

        return response()->json($devices->limit(self::OPTIONS)->get());
    }
}
