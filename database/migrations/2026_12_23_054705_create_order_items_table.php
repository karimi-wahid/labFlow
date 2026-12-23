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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id');
            $table->foreignId('lab_test_id');
            $table->string('test_code');
            $table->string('test_name');
            $table->unsignedBigInteger('price_minor')->default(0);
            $table->string('status')->default('pending');
            $table->foreignId('sample_id')->nullable();
            $table->foreignId('result_entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('result_entered_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('amended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('amended_at')->nullable();
            $table->text('amendment_reason')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'order_id']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'sample_id']);

            $table->foreign(['tenant_id', 'order_id'])
                ->references(['tenant_id', 'id'])
                ->on('orders')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'lab_test_id'])
                ->references(['tenant_id', 'id'])
                ->on('lab_tests')
                ->restrictOnDelete();

            $table->foreign(['tenant_id', 'sample_id'])
                ->references(['tenant_id', 'id'])
                ->on('samples')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
