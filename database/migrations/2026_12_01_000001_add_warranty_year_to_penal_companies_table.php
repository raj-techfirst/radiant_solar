<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penal_companies', function (Blueprint $table) {
            if (! Schema::hasColumn('penal_companies', 'warranty_year')) {
                $table->string('warranty_year', 255)->nullable()->after('logo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penal_companies', function (Blueprint $table) {
            if (Schema::hasColumn('penal_companies', 'warranty_year')) {
                $table->dropColumn('warranty_year');
            }
        });
    }
};
