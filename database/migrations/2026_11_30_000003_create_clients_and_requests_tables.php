<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->foreignId('server_id')->nullable()->constrained('servers')->nullOnDelete();
            $table->foreignId('assigned_technician_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('customer_id', 40)->unique();
            $table->string('name', 150)->index();
            $table->string('phone', 30)->index();
            $table->string('email')->nullable();
            $table->string('nid_number', 50)->nullable();
            $table->string('address');
            $table->string('area', 100)->index();
            $table->string('zone', 100)->nullable();
            $table->string('connection_type', 40)->default('PPPoE');
            $table->string('pppoe_username', 80)->nullable()->unique();
            $table->text('pppoe_password_encrypted')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('mac_address', 30)->nullable();
            $table->date('installation_date')->nullable();
            $table->date('subscription_start_date')->nullable();
            $table->decimal('monthly_fee', 10, 2)->default(0);
            $table->boolean('is_waiver')->default(false)->index();
            $table->string('status', 30)->default('active')->index(); // active | inactive | suspended | pending | left
            $table->date('left_at')->nullable();
            $table->string('left_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 40)->unique();
            $table->string('name', 150);
            $table->string('phone', 30)->index();
            $table->string('email')->nullable();
            $table->string('address');
            $table->string('area', 100);
            $table->foreignId('pop_id')->nullable()->constrained('pops')->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->string('connection_type', 40)->default('PPPoE');
            $table->date('preferred_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->foreignId('converted_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete();
            $table->date('start_date');
            $table->date('expiry_date');
            $table->string('billing_cycle', 30)->default('monthly'); // monthly | quarterly | yearly
            $table->decimal('agreed_price', 10, 2);
            $table->string('status', 30)->default('active')->index(); // active | expired | suspended | upgraded | downgraded | cancelled
            $table->boolean('auto_renew')->default(true);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('customer_requests');
        Schema::dropIfExists('clients');
    }
};
