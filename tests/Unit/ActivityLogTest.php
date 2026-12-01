<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_update_writes_dirty_attributes_only(): void
    {
        $user = Usuario::factory()->create(['primer_nombre' => 'Original']);

        $user->update(['primer_nombre' => 'Modificado']);

        $log = Activity::where('subject_type', Usuario::class)->where('subject_id', $user->id)->latest()->first();
        $this->assertNotNull($log);
        $this->assertArrayHasKey('primer_nombre', $log->properties['attributes'] ?? []);
        $this->assertArrayNotHasKey('password', $log->properties['attributes'] ?? []);
    }

    public function test_clean_save_writes_no_log(): void
    {
        $user = Usuario::factory()->create();
        Activity::query()->delete();

        $user->save();

        $this->assertEquals(0, Activity::where('subject_type', Usuario::class)->where('subject_id', $user->id)->count());
    }

    public function test_password_change_is_never_logged(): void
    {
        $user = Usuario::factory()->create();
        Activity::query()->delete();

        $user->update(['password' => 'nueva-clave-secreta']);

        $logs = Activity::where('subject_type', Usuario::class)->where('subject_id', $user->id)->get();
        foreach ($logs as $log) {
            $this->assertArrayNotHasKey('password', $log->properties['attributes'] ?? []);
        }

        $this->assertCount(0, $logs);
    }
}
