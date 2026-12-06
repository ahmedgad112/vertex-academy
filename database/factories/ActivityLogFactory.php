<?php

namespace Database\Factories;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->admin(),
            'action' => ActivityAction::SiteTextsUpdated,
            'target_type' => 'texts',
            'target_key' => 'site_texts',
            'target_label' => 'Page texts',
            'properties' => null,
            'ip_address' => '127.0.0.1',
        ];
    }
}
