<?php

namespace Tests\Feature;

use App\Enums\IthingsOrderStatus;
use App\Models\CustomForm;
use App\Models\CustomFormSubmission;
use App\Models\IthingsCategory;
use App\Models\IthingsOrder;
use App\Models\IthingsProduct;
use App\Services\IthingsSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class IthingsPo2AndConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_side_option_surcharges_and_checkout_idempotency(): void
    {
        $this->seed();

        $cat = IthingsCategory::query()->firstOrFail();
        $product = IthingsProduct::query()->create([
            'category_id' => $cat->id,
            'name' => 'T-Shirt HIMATIF PO 2',
            'slug' => 'tshirt-himatif-po-2',
            'price' => 85000,
            'order_type' => 'ready',
            'stock' => 10,
            'status' => true,
            'option_groups' => [
                [
                    'name' => 'Size',
                    'required' => true,
                    'choices' => [
                        ['label' => 'XL', 'extra_price' => 0],
                        ['label' => '2XL', 'extra_price' => 5000],
                        ['label' => '3XL', 'extra_price' => 10000],
                    ],
                ],
                [
                    'name' => 'Model Lengan',
                    'required' => true,
                    'choices' => [
                        ['label' => 'Lengan Pendek', 'extra_price' => 0],
                        ['label' => 'Lengan Panjang', 'extra_price' => 5000],
                    ],
                ],
            ],
        ]);

        $idempotencyKey = (string) Str::uuid();
        $payload = [
            'idempotency_key' => $idempotencyKey,
            'buyer_type' => 'ti',
            'buyer_name' => 'Dimas Tester',
            'buyer_whatsapp' => '081234567890',
            'buyer_email' => 'dimas.tester@mail.unej.ac.id',
            'buyer_nim' => '242410102001',
            'buyer_angkatan' => '2024',
            'delivery_method' => 'pickup',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'selected_options' => [
                        'Size' => '3XL',
                        'Model Lengan' => 'Lengan Panjang',
                    ],
                ],
            ],
        ];

        // First submit: 85.000 + 10.000 (3XL) + 5.000 (Lengan Panjang) = 100.000 x 2 = 200.000
        $first = $this->post(route('frontpage.ithings.checkout.store'), $payload);
        $order = IthingsOrder::query()->with('items')->firstOrFail();
        $first->assertRedirect(route('frontpage.ithings.order.success', $order->order_code));

        $this->assertEquals(200000.0, (float) $order->total_amount);
        $this->assertEquals(8, $product->fresh()->stock);
        $this->assertStringContainsString('Size: 3XL', (string) $order->items->first()->variant);
        $this->assertStringContainsString('Model Lengan: Lengan Panjang', (string) $order->items->first()->variant);

        // Second submit with SAME idempotency_key: must NOT create duplicate order or decrement stock again
        $second = $this->post(route('frontpage.ithings.checkout.store'), $payload);
        $second->assertRedirect(route('frontpage.ithings.order.success', $order->order_code));

        $this->assertSame(1, IthingsOrder::query()->count());
        $this->assertEquals(8, $product->fresh()->stock);

        // Enriched WA URL includes Angkatan and Total Akhir
        $waUrl = app(IthingsSettingsService::class)->buildBuyerToAdminOrderUrl($order);
        $this->assertStringContainsString(rawurlencode('Angkatan: 2024'), $waUrl);
        $this->assertStringContainsString(rawurlencode('Total Akhir: Rp 200.000'), $waUrl);
    }

    public function test_public_form_submission_is_idempotent(): void
    {
        $this->seed();

        $form = CustomForm::query()->create([
            'title' => 'Form Uji Idempoten',
            'slug' => 'form-uji-idempoten',
            'is_active' => true,
            'max_responses' => 5,
        ]);

        $field = $form->fields()->create([
            'label' => 'Nama Lengkap',
            'type' => 'text',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $key = (string) Str::uuid();
        $payload = [
            'idempotency_key' => $key,
            'field_'.$field->id => 'Budi Santoso',
        ];

        $this->post(route('frontpage.forms.submit', $form->slug), $payload)
            ->assertRedirect(route('frontpage.forms.show', $form->slug));

        $this->post(route('frontpage.forms.submit', $form->slug), $payload)
            ->assertRedirect(route('frontpage.forms.show', $form->slug));

        $this->assertSame(1, CustomFormSubmission::query()->where('custom_form_id', $form->id)->count());
    }
}
