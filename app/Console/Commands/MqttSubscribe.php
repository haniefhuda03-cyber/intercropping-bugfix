<?php

namespace App\Console\Commands;

use App\Services\Telemetry;
use App\Services\TelemetryInbox;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use JsonException;
use PDOException;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\Repositories\MemoryRepository;
use PhpMqtt\Client\Subscription;
use Throwable;

class MqttSubscribe extends Command
{
    protected $signature = 'mqtt:subscribe';

    protected $description = 'Receive telemetry as a supervised, single MQTT consumer';

    private bool $stop = false;

    /**
     * The signal handler can request shutdown between two loop iterations.
     *
     * @phpstan-impure
     */
    private function running(): bool
    {
        return ! $this->stop;
    }

    public function handle(Telemetry $telemetry): int
    {
        $prefix = config('mqtt.prefix');
        $legacy = config('mqtt.legacy_topic');
        if (! preg_match('/^[a-z0-9_-]{1,32}$/D', $prefix)
            || ($legacy && (strpbrk($legacy, '#+') !== false || ! config('mqtt.legacy_device')))
            || (! config('mqtt.tls') && ! app()->environment('local', 'testing'))) {
            $this->error('Invalid MQTT configuration.');

            return self::FAILURE;
        }
        if (extension_loaded('pcntl')) {
            $this->trap([SIGTERM, SIGINT], function () {
                $this->stop = true;
            });
        }

        $settings = (new ConnectionSettings)
            ->setUsername(config('mqtt.username'))->setPassword(config('mqtt.password'))
            ->setUseTls(config('mqtt.tls'))->setTlsVerifyPeer(true)->setTlsVerifyPeerName(true)
            ->setTlsCertificateAuthorityFile(config('mqtt.ca'))
            ->setConnectTimeout(5)->setSocketTimeout(5)->setKeepAliveInterval(10);

        $inbox = new TelemetryInbox(storage_path("app/mqtt-$prefix.sqlite"));
        $receive = function (string $topic, string $message, bool $retained = false) use ($telemetry, $inbox, $legacy) {
            if ($retained) {
                return;
            }
            try {
                if ($topic === $legacy) {
                    $telemetry->ingest($topic, $message);

                    return;
                }
                $inbox->accept($topic, $message);
            } catch (PDOException $e) {
                Log::critical('Telemetry storage failed', ['type' => $e::class]);

                throw $e;
            } catch (JsonException|InvalidArgumentException|ValidationException) {
                Log::warning('Telemetry rejected', ['bytes' => strlen($message)]);
            }
        };

        $persistent = config('mqtt.persistent_session') === true;
        $topic = $prefix.'/+/telemetry';
        $retryAt = 0;
        $delay = 1;
        while ($this->running()) {
            $subscriptions = new MemoryRepository;
            if ($persistent) {
                // A resumed session can deliver queued telemetry before the new SUBACK.
                $subscriptions->addSubscription(new Subscription($topic, 1, $receive));
            }
            $client = new MqttClient(config('mqtt.host'), config('mqtt.port'), $prefix.'-subscriber', repository: $subscriptions);
            try {
                $client->connect($settings, ! $persistent);
                $client->subscribe($topic, $receive, 1);
                if ($legacy) {
                    $client->subscribe($legacy, $receive, 1);
                }

                $start = microtime(true);
                $beat = 0;
                while ($this->running() && $client->isConnected()) {
                    $client->loopOnce($start, true);
                    if (time() >= $retryAt) {
                        try {
                            $inbox->drain($telemetry);
                        } catch (QueryException) {
                            DB::disconnect();
                            $retryAt = time() + 3;
                            Log::error('Telemetry database unavailable', ['pending' => $inbox->pending()]);
                        }
                    }
                    if (time() >= $beat) {
                        Cache::put('mqtt:heartbeat', true, 8);
                        $beat = time() + 2;
                    }
                    if (microtime(true) - $start > 15) {
                        $delay = 1;
                    }
                }
            } catch (Throwable $e) {
                Log::error('Telemetry worker disconnected', ['type' => $e::class]);
                DB::disconnect();
            } finally {
                Cache::forget('mqtt:heartbeat');
                try {
                    if ($client->isConnected()) {
                        $client->disconnect();
                    }
                } catch (Throwable) {
                    Log::warning('MQTT disconnect failed');
                }
            }
            if ($this->running()) {
                sleep($delay);
                $delay = min(30, $delay * 2);
            }
        }

        return self::SUCCESS;
    }
}
