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

            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();

            // ID позиции из исходного JSON.
            $table->unsignedInteger('source_item_id')->nullable();

            $table->unsignedInteger('sort_order')->default(0);

            $table->text('client_name');

            $table->string('matching_status')->default('pending');

            // Данные подобранного товара поставщика.
            $table->text('supplier_name')->nullable();
            $table->string('supplier_sku')->nullable();

            $table->unsignedInteger('quantity');
            $table->string('unit', 20);

            // Целое число копеек. NULL означает, что цена ещё неизвестна.
            $table->unsignedBigInteger('unit_price_kopecks')->nullable();

            $table->string('shipping_eta')->nullable();

            $table->timestamps();

            $table->index(['order_id', 'matching_status']);
            $table->unique(['order_id', 'source_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
