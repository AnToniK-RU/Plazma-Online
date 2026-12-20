<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('demo_client_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('number')->unique();
            $table->char('currency', 3)->default('RUB');

            // Статусы обработки и оплаты независимы.
            $table->string('processing_status')->default('received');
            $table->string('payment_status')->default('unpaid');

            // Реквизиты плательщика.
            $table->string('payer_name')->nullable();
            $table->string('payer_inn', 12)->nullable();
            $table->string('payer_kpp', 9)->nullable();
            $table->text('payer_address')->nullable();
            $table->string('payer_email')->nullable();
            $table->boolean('payer_is_fictional')->default(false);

            // Сведения о счёте.
            $table->string('invoice_number')->nullable();
            $table->boolean('invoice_is_training')->default(false);
            $table->text('invoice_note')->nullable();

            $table->text('processing_note')->nullable();

            // Используется для контроля актуальности данных при опросе.
            $table->unsignedInteger('version')->default(1);

            $table->timestamps();

            $table->index(['demo_client_id', 'processing_status']);
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
