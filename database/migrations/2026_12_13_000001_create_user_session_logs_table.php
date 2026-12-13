<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_session_logs')) {
            Schema::create('user_session_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('session_id', 128)->nullable()->index();
                $table->string('role_context', 30)->default('customer');
                $table->string('login_method', 40)->default('web');
                $table->timestamp('login_at')->index();
                $table->timestamp('last_activity_at')->nullable()->index();
                $table->timestamp('logout_at')->nullable()->index();
                $table->string('logout_reason', 40)->nullable();
                $table->unsignedBigInteger('duration_seconds')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->string('device_summary', 120)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'last_seen_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('last_seen_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_session_logs');
    }
};
