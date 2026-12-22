<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Kept nullable: an order must survive a product being removed from the shop.
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            // A copy of what was bought, so later price or name changes don't rewrite old orders.
            $table->string('product_name');
            $table->string('size')->nullable();
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
