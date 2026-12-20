<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();

            // Например: status_changed, item_matched, price_changed, comment.
            $table->string('event_type');

            $table->text('description')->nullable();

            // Значения до и после изменения.
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            // system или manager.
            $table->string('actor_type')->default('system');
            $table->string('actor_label')->nullable();

            $table->timestamps();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_events');
    }
};
