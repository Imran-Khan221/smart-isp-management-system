<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->string('name', 120);
            $table->string('host', 120);
            $table->unsignedInteger('api_port')->default(8728);
            $table->text('username_encrypted');
            $table->text('password_encrypted');
            $table->string('routeros_version', 40)->default('v7.14');
            $table->unsignedTinyInteger('timeout_seconds')->default(5);
            $table->string('mode', 20)->default('live'); // live | demo
            $table->boolean('is_enabled')->default(true)->index();
            $table->string('connection_status', 30)->default('disconnected')->index(); // connected | disconnected | error
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('server_backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('server_id')->constrained('servers')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('backup_name', 160);
            $table->string('file_path')->nullable();
            $table->unsignedInteger('file_size_kb')->default(0);
            $table->string('mode', 20)->default('live');
            $table->string('status', 30)->default('completed');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 120)->unique();
            $table->unsignedInteger('download_speed_mbps');
            $table->unsignedInteger('upload_speed_mbps');
            $table->decimal('monthly_price', 10, 2);
            $table->decimal('installation_fee', 10, 2)->default(0);
            $table->unsignedInteger('validity_days')->default(30);
            $table->string('mikrotik_profile', 80)->nullable();
            $table->text('description')->nullable();
            $table->string('status', 30)->default('active')->index(); // active | inactive
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
        Schema::dropIfExists('server_backups');
        Schema::dropIfExists('servers');
    }
};
