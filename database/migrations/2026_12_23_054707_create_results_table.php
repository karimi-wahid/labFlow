<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id');
            $table->foreignId('lab_test_component_id');
            $table->text('value')->nullable();
            $table->decimal('numeric_value', 12, 4)->nullable();
            $table->string('abnormal_flag')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['order_item_id', 'lab_test_component_id']);
            $table->index(['tenant_id', 'order_item_id']);

            $table->foreign(['tenant_id', 'order_item_id'])
                ->references(['tenant_id', 'id'])
                ->on('order_items')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'lab_test_component_id'])
                ->references(['tenant_id', 'id'])
                ->on('lab_test_components')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('results');
    }
};
