<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inveter_companies', function (Blueprint $table) {
            if (! Schema::hasColumn('inveter_companies', 'warranty_year')) {
                $table->string('warranty_year', 255)->nullable()->after('name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inveter_companies', function (Blueprint $table) {
            if (Schema::hasColumn('inveter_companies', 'warranty_year')) {
                $table->dropColumn('warranty_year');
            }
        });
    }
};
