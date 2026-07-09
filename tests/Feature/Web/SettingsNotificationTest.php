<?php

namespace Tests\Feature\Web;

use App\Models\Emi;
use App\Models\EmiPayment;
use App\Models\Product;
use Carbon\Carbon;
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
            'notify_emi_due' => '1',
            'emi_reminder_days' => '5',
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
            'emi_due' => true,
            'emi_reminder_days' => 5,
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
                    'emi_due' => false,
                    'emi_reminder_days' => 3,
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

    public function test_upcoming_emi_installment_is_returned_in_header_feed(): void
    {
        Carbon::setTestNow('2026-07-09 10:00:00');

        $this->company->update([
            'settings' => [
                'notification_settings' => [
                    'enabled' => true,
                    'out_of_stock' => false,
                    'low_stock' => false,
                    'overdue_bills' => false,
                    'due_today' => false,
                    'emi_due' => true,
                    'emi_reminder_days' => 3,
                    'chat_messages' => false,
                ],
            ],
        ]);

        $emi = Emi::create([
            'user_id' => $this->user->id,
            'company_id' => $this->company->id,
            'emi_number' => 'EMI-ALERT-001',
            'type' => 'given',
            'party_name' => 'Reminder Customer',
            'principal_amount' => 10000,
            'interest_rate' => 0,
            'interest_type' => 'flat',
            'tenure_months' => 1,
            'emi_amount' => 10000,
            'total_interest' => 0,
            'total_amount' => 10000,
            'total_remaining' => 10000,
            'remaining_installments' => 1,
            'start_date' => '2026-07-11',
            'end_date' => '2026-07-11',
            'status' => 'active',
        ]);

        EmiPayment::create([
            'emi_id' => $emi->id,
            'user_id' => $this->user->id,
            'installment_number' => 1,
            'due_date' => '2026-07-11',
            'emi_amount' => 10000,
            'outstanding_balance' => 10000,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($this->user)->getJson(route('notifications.data'));
        Carbon::setTestNow();

        $response->assertOk()
            ->assertJsonFragment([
                'title' => 'EMI EMI-ALERT-001 installment #1',
                'message' => 'Reminder Customer — Rs. 10,000.00 due in 2 days',
                'url' => route('emis.show', $emi),
            ])
            ->assertJsonPath('totalCount', 1)
            ->assertJsonPath('unreadCount', 1);
    }
}