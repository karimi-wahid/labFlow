<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The patient directory lists a tenant's patients newest first, so this
     * index serves its ORDER BY created_at DESC, id DESC without a sort.
     */
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->index(['tenant_id', 'created_at', 'id'], 'patients_tenant_created_at_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropIndex('patients_tenant_created_at_id_index');
        });
    }
};
