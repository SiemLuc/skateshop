<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['reference', 'status', 'payment_method', 'name', 'email', 'phone', 'total_cents', 'payment_id'])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'total_cents' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->reference ??= Str::upper(Str::random(10));
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    protected function total(): Attribute
    {
        return Attribute::get(fn () => Money::format($this->total_cents));
    }

    /**
     * Cancel and put the items back on the wall. Does nothing for orders that are already closed,
     * so a webhook that arrives twice can't add the stock back twice.
     */
    public function cancel(): void
    {
        DB::transaction(function () {
            $order = static::whereKey($this->id)->lockForUpdate()->firstOrFail();

            if (! $order->status->isOpen()) {
                return;
            }

            foreach ($order->items as $item) {
                ProductVariant::whereKey($item->product_variant_id)->increment('stock', $item->quantity);
            }

            $order->update(['status' => OrderStatus::Cancelled]);
        });

        $this->refresh();
    }
}
