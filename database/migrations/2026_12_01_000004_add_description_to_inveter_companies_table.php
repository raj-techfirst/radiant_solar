<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inveter_companies', function (Blueprint $table) {
            if (! Schema::hasColumn('inveter_companies', 'description')) {
                $table->text('description')->nullable()->after('warranty_year');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inveter_companies', function (Blueprint $table) {
            if (Schema::hasColumn('inveter_companies', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
