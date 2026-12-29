<?php

namespace App\Models;

use App\Enums\IthingsOrderStatus;
use App\Enums\IthingsPaymentStatus;
use App\Support\PrivateStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class IthingsOrder extends Model
{
    protected $fillable = [
        'order_code',
        'idempotency_key',
        'batch_id',
        'promo_id',
        'promo_code',
        'buyer_type',
        'buyer_name',
        'buyer_whatsapp',
        'buyer_email',
        'buyer_nim',
        'buyer_angkatan',
        'buyer_affiliation',
        'delivery_method',
        'shipping_province',
        'shipping_address',
        'shipping_city',
        'shipping_district',
        'shipping_village',
        'shipping_landmark',
        'shipping_postal_code',
        'shipping_lat',
        'shipping_lng',
        'courier_preference',
        'shipping_cost',
        'tracking_number',
        'buyer_notes',
        'admin_notes',
        'subtotal',
        'discount_amount',
        'total_amount',
        'status',
        'payment_status',
        'payment_method',
        'payment_proof_path',
        'payment_proof_uploaded_at',
        'payment_reminder_sent_at',
        'contacted_at',
        'picked_up_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => IthingsOrderStatus::class,
            'payment_status' => IthingsPaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'payment_proof_uploaded_at' => 'datetime',
            'payment_reminder_sent_at' => 'datetime',
            'contacted_at' => 'datetime',
            'picked_up_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(IthingsBatch::class, 'batch_id');
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(IthingsPromo::class, 'promo_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(IthingsOrderItem::class, 'order_id');
    }

    public function whatsappLast4(): string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->buyer_whatsapp) ?? '';

        return substr($digits, -4);
    }

    public function getFormattedSubtotalAttribute(): string
    {
        return 'Rp '.number_format((float) $this->subtotal, 0, ',', '.');
    }

    public function getFormattedDiscountAmountAttribute(): string
    {
        return 'Rp '.number_format((float) $this->discount_amount, 0, ',', '.');
    }

    public function getFormattedShippingCostAttribute(): string
    {
        return 'Rp '.number_format((float) $this->shipping_cost, 0, ',', '.');
    }

    public function getFormattedTotalAmountAttribute(): string
    {
        return 'Rp '.number_format((float) $this->total_amount, 0, ',', '.');
    }

    public function deliveryMethodLabel(): string
    {
        return $this->delivery_method === 'shipping'
            ? 'Kirim Ekspedisi'
            : 'Ambil Sendiri';
    }

    public function paymentMethodLabel(): string
    {
        $method = strtolower(trim((string) $this->payment_method));

        if ($method === 'cash' || $method === 'tunai') {
            return 'Tunai';
        }

        if ($method === '' || $method === 'qris') {
            return 'QRIS';
        }

        return (string) $this->payment_method;
    }

    public function buyerTypeLabel(): string
    {
        return $this->buyer_type === 'umum'
            ? 'Umum / Luar TI'
            : 'Mahasiswa TI UNEJ';
    }

    public function fullShippingAddress(): string
    {
        $parts = array_filter([
            $this->shipping_address,
            $this->shipping_village ? 'Kel. '.$this->shipping_village : null,
            $this->shipping_district ? 'Kec. '.$this->shipping_district : null,
            $this->shipping_city,
            $this->shipping_province,
            $this->shipping_postal_code ? 'Kode Pos '.$this->shipping_postal_code : null,
        ]);

        $base = implode(', ', $parts);
        if (filled($this->shipping_landmark)) {
            $base .= ($base !== '' ? ' ' : '').'(Patokan: '.$this->shipping_landmark.')';
        }

        return $base;
    }

    public function shippingMapsUrl(): ?string
    {
        if ($this->shipping_lat === null || $this->shipping_lng === null) {
            return null;
        }

        return 'https://maps.google.com/?q='.$this->shipping_lat.','.$this->shipping_lng;
    }

    public function resolvePaymentProofDisk(): ?string
    {
        return PrivateStorage::resolveDisk($this->payment_proof_path);
    }

    public function deletePaymentProof(): void
    {
        PrivateStorage::delete($this->payment_proof_path);
    }

    public static function generateUniqueCode(): string
    {
        $prefix = 'ITH-'.now()->setTimezone('Asia/Jakarta')->format('ymd').'-';

        do {
            $code = $prefix.Str::upper(Str::random(4));
        } while (static::query()->where('order_code', $code)->exists());

        return $code;
    }
}
