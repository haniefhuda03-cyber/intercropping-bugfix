<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use JsonException;
use PDO;

final class TelemetryInbox
{
    private PDO $db;

    public function __construct(string $path)
    {
        $this->db = new PDO('sqlite:'.$path);
        $this->db->exec('PRAGMA synchronous=FULL');
        $this->db->exec('PRAGMA max_page_count=16384');
        $this->db->exec('CREATE TABLE IF NOT EXISTS pending (
            id INTEGER PRIMARY KEY, topic TEXT NOT NULL, payload BLOB NOT NULL, received TEXT NOT NULL
        )');
    }

    public function accept(string $topic, string $payload): void
    {
        if (strlen($payload) > Telemetry::MAX_BYTES || strlen($topic) > 128) {
            throw new InvalidArgumentException;
        }

        $this->db->prepare('INSERT INTO pending(topic, payload, received) VALUES (?, ?, ?)')
            ->execute([$topic, $payload, CarbonImmutable::now('UTC')->format('Y-m-d H:i:s.u')]);
    }

    public function pending(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM pending')->fetchColumn();
    }

    public function drain(Telemetry $telemetry): void
    {
        $rows = $this->db->query('SELECT * FROM pending ORDER BY id LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            try {
                $telemetry->ingest($row['topic'], $row['payload'], CarbonImmutable::parse($row['received'], 'UTC'));
            } catch (JsonException|InvalidArgumentException|ValidationException) {
                Log::warning('Telemetry rejected', ['bytes' => strlen($row['payload'])]);
            }
            // A crash after MySQL commit is safe to replay via the unique device/message key.
            $this->db->prepare('DELETE FROM pending WHERE id = ?')->execute([$row['id']]);
        }
    }
}
