<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('divisions', function (Blueprint $table): void {
            $table->string('scope', 30)->default('operational')->after('description');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('gender', 1)->default('L')->after('email');
            $table->date('attendance_unlocked_date')->nullable()->after('avatar');
            $table->string('attendance_locked_reason', 255)->nullable()->after('attendance_unlocked_date');
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->string('punctuality_status', 30)->nullable()->after('clock_in');
        });

        Schema::table('leaves', function (Blueprint $table): void {
            $table->string('leave_detail', 100)->nullable()->after('leave_type');
            $table->text('special_note')->nullable()->after('reason');
            $table->boolean('exceeds_limit')->default(false)->after('days_count');
            $table->boolean('is_director_notice')->default(false)->after('exceeds_limit');
        });

        Schema::create('client_briefs', function (Blueprint $table): void {
            $table->id();
            $table->string('client_name', 150);
            $table->string('client_contact', 150)->nullable();
            $table->string('title', 200);
            $table->text('description');
            $table->string('priority', 20)->default('Sedang');
            $table->date('start_date');
            $table->date('due_date');
            $table->string('attachment', 255)->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('gm_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('gm_note')->nullable();
            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('manager_note')->nullable();
            $table->foreignId('supervisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('supervisor_note')->nullable();
            $table->string('status', 30)->default('pending_gm')->index();
            $table->timestamps();
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('client_brief_id')
                ->nullable()
                ->after('assigned_by')
                ->constrained('client_briefs')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('client_brief_id');
        });

        Schema::dropIfExists('client_briefs');

        Schema::table('leaves', function (Blueprint $table): void {
            $table->dropColumn(['leave_detail', 'special_note', 'exceeds_limit', 'is_director_notice']);
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropColumn('punctuality_status');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['gender', 'attendance_unlocked_date', 'attendance_locked_reason']);
        });

        Schema::table('divisions', function (Blueprint $table): void {
            $table->dropColumn('scope');
        });
    }
};
