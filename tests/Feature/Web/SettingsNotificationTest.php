<?php

namespace Tests\Feature\Web;

use App\Models\Product;
use Tests\AutocareTestCase;

class SettingsNotificationTest extends AutocareTestCase
{
    public function test_settings_page_shows_notification_settings_section(): void
    {
        $response = $this->actingAs($this->user)->get(route('settings.index'));

        $response->assertOk();
        $response->assertSee('Notification Settings');
        $response->assertSee(route('settings.notifications.update'), false);
    }

    public function test_can_update_notification_settings(): void
    {
        $response = $this->actingAs($this->user)->put(route('settings.notifications.update'), [
            'notifications_enabled' => '1',
            'notify_out_of_stock' => '1',
            'notify_low_stock' => '0',
            'notify_overdue_bills' => '1',
            'notify_due_today' => '0',
            'notify_chat_messages' => '1',
        ]);

        $response->assertRedirect();

        $this->company->refresh();
        $this->assertSame([
            'enabled' => true,
            'out_of_stock' => true,
            'low_stock' => false,
            'overdue_bills' => true,
            'due_today' => false,
            'chat_messages' => true,
        ], $this->company->settings['notification_settings']);
    }

    public function test_disabled_stock_notifications_are_not_returned_in_header_feed(): void
    {
        $this->company->update([
            'settings' => [
                'notification_settings' => [
                    'enabled' => true,
                    'out_of_stock' => false,
                    'low_stock' => false,
                    'overdue_bills' => true,
                    'due_today' => true,
                    'chat_messages' => true,
                ],
            ],
        ]);

        Product::create([
            'company_id' => $this->company->id,
            'name' => 'Silent Out Of Stock Product',
            'sku' => 'NOS-' . uniqid(),
            'purchase_price' => 100,
            'selling_price' => 150,
            'tax_rate' => 13,
            'stock_quantity' => 0,
            'min_stock_level' => 5,
            'unit' => 'pcs',
            'is_active' => true,
        ]);

        Product::create([
            'company_id' => $this->company->id,
            'name' => 'Silent Low Stock Product',
            'sku' => 'LOW-' . uniqid(),
            'purchase_price' => 100,
            'selling_price' => 150,
            'tax_rate' => 13,
            'stock_quantity' => 2,
            'min_stock_level' => 5,
            'unit' => 'pcs',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->user)->getJson(route('notifications.data'));

        $response->assertOk()
            ->assertJson([
                'notifications' => [],
                'totalCount' => 0,
                'unreadCount' => 0,
            ]);
    }
}