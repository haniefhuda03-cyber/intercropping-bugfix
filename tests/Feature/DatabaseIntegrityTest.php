<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Sensor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class DatabaseIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_grant_and_revoke_roll_back_when_the_audit_write_fails(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user = User::factory()->create();
        $device = Device::create(['name' => 'A', 'code' => 'a']);
        $url = route('devices.access', [$device, $user]);
        $this->withoutExceptionHandling()->actingAs($admin);
        $fail = true;
        DB::connection()->beforeExecuting(function (string $sql) use (&$fail) {
            if ($fail && str_starts_with($sql, 'insert into') && str_contains($sql, 'access_events')) {
                throw new RuntimeException('audit unavailable');
            }
        });
        foreach (['put', 'delete'] as $method) {
            $fail = true;
            try {
                $this->$method($url);
                $this->fail('Expected an audit exception');
            } catch (RuntimeException $exception) {
                $this->assertSame('audit unavailable', $exception->getMessage());
            }
            $this->assertSame($method === 'delete', $user->devices()->exists());
            $this->assertDatabaseCount('access_events', $method === 'delete' ? 1 : 0);
            $fail = false;
            $this->$method($url)->assertRedirect();
        }
        $this->assertDatabaseCount('access_events', 2);
        $this->assertFalse($user->devices()->exists());
    }

    public function test_admin_only_loads_grants_on_the_requested_page(): void
    {
        $user = User::factory()->create();
        for ($i = 1; $i <= 21; $i++) {
            $device = Device::create(['code' => sprintf('plot-%02d', $i), 'name' => 'Field']);
            $user->devices()->attach($device);
        }
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin', ['username' => $user->username, 'page' => 2]))
            ->assertOk()->assertViewHas('granted', [$device->id])->assertSee('Cabut akses');
    }

    public function test_deep_history_keeps_filters_ties_and_partial_page_without_stale_cache(): void
    {
        $device = Device::create(['code' => 'a', 'name' => 'A']);
        $user = User::factory()->create();
        $user->devices()->attach($device);
        $row = array_fill_keys(Sensor::FIELDS, 0) + [
            'device_id' => $device->id, 'relay' => false, 'received_at' => '2026-01-01 17:00:59.999999',
        ];
        $first = DB::table('sensors')->insertGetId($row);
        DB::table('sensors')->insert(array_fill(0, 20, $row));
        DB::table('sensors')->insert(['received_at' => '2026-01-01 17:01:00'] + $row);
        $url = '/api/sensors?device_id='.$device->id.'&date=2026-01-02&start_time=00:00&end_time=00:00&per_page=10&page=';
        $this->actingAs($user)->getJson($url.'3')->assertJsonPath('total', 21)
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first)
            ->assertJsonMissingPath('data.0.page_id');
        $this->getJson($url.'4')->assertJsonCount(0, 'data')->assertJsonPath('last_page', 3);
        $new = DB::table('sensors')->insertGetId($row);
        $this->getJson($url.'1')->assertJsonPath('total', 22)->assertJsonPath('data.0.id', $new);
        Cache::put('mqtt:heartbeat', true, 8);
        $user->devices()->detach($device);
        $this->getJson($url.'3')->assertForbidden();
        $this->getJson('/export-histori/all?device_id='.$device->id)->assertForbidden();
    }
}
