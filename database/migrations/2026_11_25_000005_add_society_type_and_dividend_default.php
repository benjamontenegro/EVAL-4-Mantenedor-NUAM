<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('calificaciones_locales', function (Blueprint $table) {
            $table->char('society_type', 1)->nullable()->after('event_sequence');
            $table->unsignedInteger('dividend_number')->nullable()->default(0)->change();
        });

        Schema::table('calificaciones_bolsa', function (Blueprint $table) {
            $table->char('society_type', 1)->nullable()->after('event_sequence');
            $table->unsignedInteger('dividend_number')->nullable()->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('calificaciones_bolsa', function (Blueprint $table) {
            $table->dropColumn('society_type');
            $table->unsignedInteger('dividend_number')->nullable()->default(null)->change();
        });

        Schema::table('calificaciones_locales', function (Blueprint $table) {
            $table->dropColumn('society_type');
            $table->unsignedInteger('dividend_number')->nullable()->default(null)->change();
        });
    }
};
