<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('factor_catalogue', function (Blueprint $table) {
            $table->unsignedSmallInteger('code')->primary();
            $table->string('name', 120);
            $table->string('rule_version', 24)->default('calc-1');
            $table->boolean('active')->default(true);
        });

        Schema::create('calificaciones_locales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('corridor_id')->constrained('corridors')->restrictOnDelete();
            $table->unsignedSmallInteger('exercise');
            $table->char('market', 3);
            $table->string('instrument', 50);
            $table->string('instrument_key', 50);
            $table->decimal('event_sequence', 10, 0)->unsigned();
            $table->date('payment_date');
            $table->unsignedInteger('dividend_number')->nullable();
            $table->decimal('historical_value', 18, 2)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('isfut')->default(false);
            $table->decimal('update_factor', 10, 8)->nullable();
            $table->enum('capture_mode', ['amount', 'factor']);
            $table->enum('input_source', ['manual', 'csv_amount', 'csv_factor']);
            $table->string('rule_version', 24)->default('calc-1');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['corridor_id', 'exercise', 'market', 'instrument_key', 'event_sequence'], 'qualification_business_key_unique');
            $table->index(['corridor_id', 'market', 'exercise']);
            $table->index(['corridor_id', 'input_source', 'updated_at']);
        });

        Schema::create('calificacion_detalles', function (Blueprint $table) {
            $table->foreignId('calificacion_id')->constrained('calificaciones_locales')->cascadeOnDelete();
            $table->unsignedSmallInteger('factor_code');
            $table->decimal('original_amount', 18, 2)->nullable();
            $table->decimal('factor_value', 10, 8);
            $table->primary(['calificacion_id', 'factor_code']);
            $table->foreign('factor_code')->references('code')->on('factor_catalogue')->restrictOnDelete();
        });

        Schema::create('calificaciones_bolsa', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('exercise');
            $table->char('market', 3);
            $table->string('instrument', 50);
            $table->string('instrument_key', 50);
            $table->decimal('event_sequence', 10, 0)->unsigned();
            $table->date('payment_date');
            $table->unsignedInteger('dividend_number')->nullable();
            $table->decimal('historical_value', 18, 2)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('isfut')->default(false);
            $table->decimal('update_factor', 10, 8)->nullable();
            $table->string('reference_batch', 64)->nullable();
            $table->timestamps();
            $table->unique(['exercise', 'market', 'instrument_key', 'event_sequence'], 'bolsa_business_key_unique');
            $table->index(['market', 'exercise']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calificaciones_bolsa');
        Schema::dropIfExists('calificacion_detalles');
        Schema::dropIfExists('calificaciones_locales');
        Schema::dropIfExists('factor_catalogue');
    }
};
