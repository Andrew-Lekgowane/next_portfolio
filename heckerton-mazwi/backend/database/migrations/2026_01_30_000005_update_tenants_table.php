<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (!Schema::hasColumn('tenants', 'tenant_name')) {
                $table->string('tenant_name')->after('id')->nullable();
            }
            if (!Schema::hasColumn('tenants', 'tenant_code')) {
                $table->string('tenant_code')->after('tenant_name')->nullable();
            }
            if (!Schema::hasColumn('tenants', 'email')) {
                $table->string('email')->after('tenant_code')->nullable();
            }
            if (!Schema::hasColumn('tenants', 'partner_id')) {
                $table->foreignId('partner_id')->nullable()->after('email')->constrained('partners')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['tenant_name', 'tenant_code', 'email', 'partner_id']);
        });
    }
};
