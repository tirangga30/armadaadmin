<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor_user_id', 100)->nullable()->index();
            $table->string('actor_name', 120);
            $table->string('actor_role', 40)->default('ADMIN');
            $table->string('action', 80)->index();
            $table->string('entity_type', 60)->index();
            $table->string('entity_id', 120)->nullable()->index();
            $table->string('result', 20)->default('SUCCESS');
            $table->string('ip_address', 64)->nullable();
            $table->text('details')->nullable();
            $table->timestamp('occurred_at')->index();
        });

        Schema::create('admin_user_metadata', function (Blueprint $table) {
            $table->string('user_id', 120)->primary();
            $table->string('username', 100);
            $table->string('email', 150)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('role', 40)->default('DRIVER');
            $table->string('status', 40)->default('ACTIVE');
            $table->string('created_by_user_id', 120)->nullable();
            $table->string('created_by_username', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('admin_device_sessions', function (Blueprint $table) {
            $table->string('id', 120)->primary();
            $table->string('user_id', 120)->index();
            $table->string('username', 100);
            $table->string('role', 40);
            $table->string('platform', 60)->default('Admin Web');
            $table->string('device_label', 180)->nullable();
            $table->string('ip_address', 64)->nullable();
            $table->string('status', 30)->default('ACTIVE')->index();
            $table->string('revoked_by_user_id', 120)->nullable();
            $table->string('revoked_reason', 255)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_active_at')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_vehicles', function (Blueprint $table) {
            $table->string('id', 120)->primary();
            $table->string('plate_number', 40);
            $table->string('vehicle_type', 60);
            $table->decimal('capacity_weight_kg', 10, 2)->nullable();
            $table->decimal('capacity_volume_m3', 10, 2)->nullable();
            $table->string('status', 30)->default('AVAILABLE')->index();
            $table->string('assigned_driver_id', 120)->nullable();
            $table->string('assigned_driver_name', 120)->nullable();
            $table->text('notes')->nullable();
            $table->string('updated_by_user_id', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_vehicles');
        Schema::dropIfExists('admin_device_sessions');
        Schema::dropIfExists('admin_user_metadata');
        Schema::dropIfExists('admin_audit_logs');
    }
};
