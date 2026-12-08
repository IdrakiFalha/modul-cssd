<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pickups', function (Blueprint $table) {
            $table->id();
            $table->string('pickup_number', 32)->unique();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('delivery_method', 32);
            $table->string('status', 32)->index();
            $table->foreignId('dispatched_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dispatched_at');
            $table->foreignId('confirmed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('receiver_name')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['unit_id', 'status']);
        });

        Schema::create('item_batch_pickup', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pickup_id')->constrained('pickups')->cascadeOnDelete();
            $table->foreignId('item_batch_id')->constrained('item_batches')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['pickup_id', 'item_batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_batch_pickup');
        Schema::dropIfExists('pickups');
    }
};
