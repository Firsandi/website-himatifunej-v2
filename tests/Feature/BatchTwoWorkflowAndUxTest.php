<?php

namespace Tests\Feature;

use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Enums\UserRole;
use App\Mail\IthingsOrderStatusUpdatedMail;
use App\Models\CustomForm;
use App\Models\IthingsOrder;
use App\Models\Proker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BatchTwoWorkflowAndUxTest extends TestCase
{
    use RefreshDatabase;

    public function test_ithings_order_update_and_quick_complete_send_status_emails_and_show_copy_wa_button(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);
        $order = IthingsOrder::query()->create([
            'order_code' => 'ITH-STAT1',
            'buyer_type' => 'ti',
            'buyer_name' => 'Budi Santoso',
            'buyer_whatsapp' => '6281234567890',
            'buyer_email' => 'budi@example.com',
            'delivery_method' => 'shipping',
            'payment_method' => 'qris',
            'subtotal' => 90000,
            'discount_amount' => 0,
            'shipping_cost' => 15000,
            'total_amount' => 105000,
            'status' => IthingsOrderStatus::Pending,
            'payment_status' => IthingsPaymentStatus::Unpaid,
        ]);

        // Show page renders quick-copy WA button
        $this->actingAs($admin)
            ->get(route('dashboard.admin.ithings-orders.show', $order))
            ->assertOk()
            ->assertSee('Salin Pesan WA');

        // Marking payment Paid triggers "Pembayaran Terverifikasi" email
        $this->actingAs($admin)
            ->put(route('dashboard.admin.ithings-orders.update', $order), [
                'status' => IthingsOrderStatus::Confirmed->value,
                'payment_status' => IthingsPaymentStatus::Paid->value,
                'shipping_cost' => 15000,
            ])
            ->assertRedirect();

        Mail::assertSent(IthingsOrderStatusUpdatedMail::class, fn (IthingsOrderStatusUpdatedMail $mail): bool => $mail->hasTo('budi@example.com')
            && $mail->headline === 'Pembayaran Terverifikasi');

        // Filling tracking number triggers "Pesanan Dikirim" email
        Mail::fake();
        $this->actingAs($admin)
            ->put(route('dashboard.admin.ithings-orders.update', $order), [
                'status' => IthingsOrderStatus::Shipped->value,
                'payment_status' => IthingsPaymentStatus::Paid->value,
                'shipping_cost' => 15000,
                'tracking_number' => 'JNE123456789',
            ])
            ->assertRedirect();

        Mail::assertSent(IthingsOrderStatusUpdatedMail::class, fn (IthingsOrderStatusUpdatedMail $mail): bool => $mail->hasTo('budi@example.com')
            && $mail->headline === 'Pesanan Dikirim');

        // Quick complete triggers "Pesanan Selesai" email
        Mail::fake();
        $this->actingAs($admin)
            ->patch(route('dashboard.admin.ithings-orders.complete', $order))
            ->assertRedirect();

        Mail::assertSent(IthingsOrderStatusUpdatedMail::class, fn (IthingsOrderStatusUpdatedMail $mail): bool => $mail->hasTo('budi@example.com')
            && $mail->headline === 'Pesanan Selesai');
    }

    public function test_custom_form_prevents_duplicate_submissions_by_nim_and_email(): void
    {
        Http::fake();

        $form = CustomForm::query()->create([
            'title' => 'Pendaftaran Workshop',
            'slug' => 'pendaftaran-workshop',
            'is_active' => true,
            'prevent_duplicate_by' => 'nim',
            'google_sheet_webhook_url' => 'https://script.google.com/macros/s/AKfycbTest12345/exec',
        ]);

        $nimField = $form->fields()->create([
            'label' => 'NIM Mahasiswa',
            'type' => 'text',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $emailField = $form->fields()->create([
            'label' => 'Email Aktif',
            'type' => 'email',
            'is_required' => true,
            'sort_order' => 2,
        ]);

        // First submission succeeds
        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$nimField->id => '242410102056',
            'field_'.$emailField->id => 'mahasiswa1@mail.unej.ac.id',
        ])->assertRedirect(route('frontpage.forms.show', $form->slug))
            ->assertSessionHas('submitted', true);

        $this->assertSame(1, $form->submissions()->count());

        // Duplicate NIM is rejected
        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$nimField->id => ' 242410102056 ',
            'field_'.$emailField->id => 'other@mail.unej.ac.id',
        ])->assertRedirect(route('frontpage.forms.show', $form->slug))
            ->assertSessionHas('error');

        $this->assertSame(1, $form->submissions()->count());

        // Switch guard to email -> duplicate email (case-insensitive) is rejected
        $form->update(['prevent_duplicate_by' => 'email']);

        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$nimField->id => '242410102099',
            'field_'.$emailField->id => 'MAHASISWA1@mail.unej.ac.id',
        ])->assertRedirect(route('frontpage.forms.show', $form->slug))
            ->assertSessionHas('error');

        $this->assertSame(1, $form->submissions()->count());

        // Distinct email succeeds
        $this->post(route('frontpage.forms.submit', $form->slug), [
            'field_'.$nimField->id => '242410102099',
            'field_'.$emailField->id => 'mahasiswa2@mail.unej.ac.id',
        ])->assertRedirect(route('frontpage.forms.show', $form->slug))
            ->assertSessionHas('submitted', true);

        $this->assertSame(2, $form->submissions()->count());
    }

    public function test_frontpage_proker_filter_open_only_shows_open_registration_prokers(): void
    {
        Proker::query()->create([
            'name' => 'Proker Sedang Buka',
            'slug' => 'proker-sedang-buka',
            'status' => true,
            'is_registration_open' => true,
            'registration_url' => 'https://example.com/daftar',
        ]);

        Proker::query()->create([
            'name' => 'Proker Sudah Tutup',
            'slug' => 'proker-sudah-tutup',
            'status' => true,
            'is_registration_open' => false,
        ]);

        // Default shows both
        $this->get(route('frontpage.proker'))
            ->assertOk()
            ->assertSee('Proker Sedang Buka')
            ->assertSee('Proker Sudah Tutup')
            ->assertSee('Sedang Buka Pendaftaran');

        // Filter=open shows only open registration proker
        $this->get(route('frontpage.proker', ['filter' => 'open']))
            ->assertOk()
            ->assertSee('Proker Sedang Buka')
            ->assertDontSee('Proker Sudah Tutup');
    }

    public function test_dashboard_renders_quick_search_command_palette(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin.index'))
            ->assertOk()
            ->assertSee('Cari menu cepat...')
            ->assertSee('Ctrl+K');
    }
}
