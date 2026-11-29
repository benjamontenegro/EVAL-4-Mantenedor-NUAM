<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('corridor_id')->after('id')->constrained('corridors')->restrictOnDelete();
            $table->foreignId('role_id')->after('corridor_id')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('password');
            $table->unique(['id', 'corridor_id'], 'users_id_corridor_unique');
            $table->index(['corridor_id', 'role_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['corridor_id', 'role_id', 'is_active']);
            $table->dropUnique('users_id_corridor_unique');
            $table->dropConstrainedForeignId('role_id');
            $table->dropConstrainedForeignId('corridor_id');
            $table->dropColumn('is_active');
        });
    }
};
