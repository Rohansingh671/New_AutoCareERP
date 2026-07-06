<?php

namespace Tests\Feature\Web;

use App\Models\DashboardConfig;
use Tests\AutocareTestCase;

class DashboardConfigTest extends AutocareTestCase
{
    public function test_can_activate_a_saved_dashboard_from_dropdown(): void
    {
        $current = DashboardConfig::create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'name' => 'Current Dashboard',
            'widgets' => DashboardConfig::getTemplates()['default']['widgets'],
            'is_active' => true,
        ]);

        $selected = DashboardConfig::create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'name' => 'Sales Dashboard',
            'widgets' => DashboardConfig::getTemplates()['sales_focused']['widgets'],
            'is_active' => false,
        ]);

        $response = $this->actingAs($this->user)
            ->post(route('dashboard.activate-config', $selected));

        $response->assertRedirect(route('dashboard'));

        $this->assertFalse($current->fresh()->is_active);
        $this->assertTrue($selected->fresh()->is_active);
    }
}