<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('employee_code', 30)->nullable()->unique();
            $table->string('avatar_path', 500)->nullable();
            $table->date('hired_at')->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::table('departments', function (Blueprint $table): void {
            $table->foreignId('head_user_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('announcements', function (Blueprint $table): void {
            $table->string('visibility', 30)->default('organization')->index();
            $table->string('status', 30)->default('published')->index();
            $table->string('attachment_path', 500)->nullable();
            $table->string('attachment_name', 255)->nullable();
        });

        Schema::create('announcement_recipients', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['announcement_id', 'user_id']);
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->string('visibility', 30)->default('organization')->index();
        });

        Schema::create('document_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('can_download')->default(true);
            $table->timestamps();
            $table->unique(['document_id', 'user_id']);
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Backfill existing roles and records safely
        DB::table('users')->where('role', 'manager')->update(['role' => 'department_head']);

        DB::table('announcements')->whereNotNull('department_id')->update(['visibility' => 'department']);
        DB::table('announcements')->where('approval_status', 'pending')->update(['status' => 'pending']);
        DB::table('announcements')->where('approval_status', 'rejected')->update(['status' => 'archived']);

        DB::table('documents')->where('is_public_to_staff', true)->update(['visibility' => 'organization']);
        DB::table('documents')->where('is_public_to_staff', false)->whereNotNull('department_id')->update(['visibility' => 'department']);
        DB::table('documents')->where('is_public_to_staff', false)->whereNull('department_id')->update(['visibility' => 'admins_only']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('document_permissions');
        Schema::table('documents', function (Blueprint $table): void {
            $table->dropColumn('visibility');
        });

        Schema::dropIfExists('announcement_recipients');
        Schema::table('announcements', function (Blueprint $table): void {
            $table->dropColumn(['visibility', 'status', 'attachment_path', 'attachment_name']);
        });

        Schema::table('departments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('head_user_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('manager_id');
            $table->dropColumn(['employee_code', 'avatar_path', 'hired_at', 'last_login_at']);
        });
    }
};
