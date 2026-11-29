<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_uuid')->unique();
            $table->foreignId('corridor_id')->constrained('corridors')->restrictOnDelete();
            $table->foreignId('user_id');
            $table->enum('load_type', ['amount', 'factor']);
            $table->string('original_name', 255);
            $table->char('sha256', 64);
            $table->string('private_path', 500);
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('valid_count')->default(0);
            $table->unsignedInteger('error_count')->default(0);
            $table->enum('status', ['previewed', 'imported', 'rejected'])->default('previewed');
            $table->json('preview_data')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->foreign(['user_id', 'corridor_id'], 'batch_user_corridor_fk')
                ->references(['id', 'corridor_id'])->on('users')->restrictOnDelete();
            $table->index(['corridor_id', 'created_at']);
        });

        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('corridor_id')->constrained('corridors')->restrictOnDelete();
            $table->foreignId('user_id');
            $table->foreignId('import_batch_id')->nullable()->constrained('import_batches')->restrictOnDelete();
            $table->string('action', 24);
            $table->string('entity_type', 64);
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->enum('source', ['manual', 'csv_amount', 'csv_factor', 'system']);
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign(['user_id', 'corridor_id'], 'audit_user_corridor_fk')
                ->references(['id', 'corridor_id'])->on('users')->restrictOnDelete();
            $table->index(['corridor_id', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_events');
        Schema::dropIfExists('import_batches');
    }
};
