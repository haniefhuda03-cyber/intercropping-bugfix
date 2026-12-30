<?php

namespace App\Http\Controllers;

use App\Http\Requests\SensorRequest;
use App\Models\Sensor;
use App\Services\MonitorSignal;
use App\Services\SensorExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HistoriController extends Controller
{
    private const FRESH_SECONDS = 20;

    public function index(SensorRequest $request): JsonResponse
    {
        $history = Sensor::history($request->validated());
        $limit = $request->integer('per_page', 30);
        $page = $request->integer('page', 1);
        if ($page === 1) {
            return response()->json($history->paginate($limit)->withQueryString());
        }

        // Skip index entries, then fetch full readings only for the requested page.
        $total = $history->count();
        $ids = (clone $history)->select('id as page_id')->forPage($page, $limit);
        $rows = ($page - 1) * $limit >= $total ? [] : $history->joinSub($ids, 'window_ids', 'page_id', '=', 'sensors.id')->get();
        $result = new LengthAwarePaginator($rows, $total, $limit, $page, ['path' => $request->url()]);

        return response()->json($result->withQueryString());
    }

    public function latest(SensorRequest $request): JsonResponse
    {
        // Take the marker before the query so a concurrent commit cannot go unnoticed.
        $headers = MonitorSignal::slots() && $request->hasHeader('X-Monitor-Context')
            ? ['X-Monitor-Version' => MonitorSignal::version($request->integer('device_id'))] : [];
        $rows = Sensor::history($request->validated())->limit(10)->get();

        return response()->json(['data' => $rows, ...$this->health($rows->first())], 200, $headers);
    }

    public function status(SensorRequest $request): JsonResponse
    {
        $latest = Sensor::history($request->validated())->select('received_at', 'measured_at')->first();

        return response()->json($this->health($latest));
    }

    private function health(?Sensor $sensor): array
    {
        $received = $sensor?->received_at;
        $measured = $sensor?->measured_at;
        $now = now()->toImmutable();
        $cutoff = $now->subSeconds(self::FRESH_SECONDS);

        return [
            'status' => Cache::has('mqtt:heartbeat') ? 'connected' : 'disconnected',
            'stale' => ! $received || $received->lt($cutoff),
            'measurement_status' => match (true) {
                ! $measured => 'unknown',
                $measured->gt($now->addSeconds(self::FRESH_SECONDS)) => 'future',
                $measured->lt($cutoff) => 'delayed',
                default => 'fresh',
            },
            'received_at' => $received?->toISOString(),
            'age_seconds' => $received ? max(0, (int) $received->diffInSeconds($now, false)) : null,
        ];
    }

    public function export(SensorRequest $request, SensorExport $export, string $jumlah = '100'): StreamedResponse
    {
        $query = Sensor::history($request->validated());
        if ($jumlah === 'all') {
            return $export->csv($query);
        }
        abort_unless(ctype_digit($jumlah) && (int) $jumlah >= 1 && (int) $jumlah <= 2000, 422);

        return $export->xlsx($query->limit((int) $jumlah));
    }
}
