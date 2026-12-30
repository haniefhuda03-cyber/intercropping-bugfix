<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevicePickerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_accessible_devices_can_be_found_and_remembered(): void
    {
        $this->getJson('/api/devices')->assertUnauthorized();
        $this->actingAs(User::factory()->unverified()->create())->getJson('/api/devices')->assertForbidden();
        $member = User::factory()->create();
        $hidden = Device::create(['code' => 'hidden', 'name' => 'Private']);
        $this->actingAs($member);
        foreach (range(1, 16) as $i) {
            $plot = Device::create(['code' => "plot-$i", 'name' => "Garden $i"]);
            $member->devices()->attach($plot);
            if ($i === 15) {
                $this->get('/dashboard')->assertSee('select name="device_id"', false);
            }
        }

        $this->get('/dashboard')->assertSee('role="combobox"', false)->assertDontSee('Private');
        $this->getJson('/api/devices')->assertOk()->assertJsonCount(15)->assertDontSee('Private');
        $this->getJson('/api/devices?q=hidden')->assertExactJson([]);
        $this->getJson('/api/devices?q=Private')->assertExactJson([]);
        $this->getJson('/api/devices?q=plot-16')->assertExactJson([$plot->only('id', 'name', 'code')]);
        $this->getJson('/api/devices?q[]=a')->assertUnprocessable();
        $this->get('/dashboard?device_id='.$hidden->id)->assertForbidden();
        $this->get('/dashboard?device_id='.$plot->id)->assertOk();
        $this->get('/status-siram')->assertViewHas('active', fn ($active) => $plot->is($active));
        $member->devices()->detach($plot);
        $this->get('/dashboard')->assertViewHas('active', fn ($active) => ! $plot->is($active));
        $this->get('/tabelhistori?device_id='.$plot->id)->assertForbidden();
    }
}
