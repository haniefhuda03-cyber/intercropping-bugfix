<?php

namespace App\Http\Controllers;

use App\Http\Requests\SensorRequest;
use App\Services\MonitorSignal;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

final class MonitorEventsController extends Controller
{
    public function __invoke(SensorRequest $request): Response
    {
        abort_unless($request->hasHeader('X-Monitor-Context'), 403);
        $device = $request->integer('device_id');
        $version = $request->header('X-Monitor-Version');
        // Each open stream occupies a PHP worker. Leave the rest for ordinary requests.
        $slots = MonitorSignal::slots();
        for ($slot = 0; $slot < $slots; $slot++) {
            $lock = Cache::lock("monitor:stream:$slot", 7);
            if (! $lock->get()) {
                continue;
            }

            return response()->stream(function () use ($device, $version, $lock) {
                try {
                    $until = microtime(true) + 4.5;
                    do {
                        if ($version !== MonitorSignal::version($device)) {
                            // The browser must re-authorize via latest to read any values.
                            echo "data: refresh\n\n";

                            return;
                        }
                        usleep(200000);
                    } while (! connection_aborted() && microtime(true) < $until);
                } finally {
                    $lock->release();
                }
            }, 200, ['Content-Type' => 'text/event-stream; charset=UTF-8', 'X-Accel-Buffering' => 'no']);
        }

        return response()->noContent();
    }
}
