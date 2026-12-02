<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penal_companies', function (Blueprint $table) {
            if (! Schema::hasColumn('penal_companies', 'description')) {
                $table->text('description')->nullable()->after('warranty_year');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penal_companies', function (Blueprint $table) {
            if (Schema::hasColumn('penal_companies', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
