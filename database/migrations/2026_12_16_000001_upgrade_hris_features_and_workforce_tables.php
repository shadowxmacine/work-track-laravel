<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('employee_code', 30)->nullable()->after('id');
            $table->string('phone', 30)->nullable()->after('gender');
            $table->string('employment_type', 20)->default('Tetap')->after('job_title');
            $table->date('joined_at')->nullable()->after('employment_type');
            $table->date('contract_ends_at')->nullable()->after('joined_at');
            $table->unsignedTinyInteger('annual_leave_quota')->default(12)->after('contract_ends_at');
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->string('work_mode', 20)->default('WFO')->after('punctuality_status');
            $table->string('clock_in_ip', 45)->nullable()->after('work_mode');
            $table->decimal('latitude', 10, 7)->nullable()->after('clock_in_ip');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('location_label', 150)->nullable()->after('longitude');
        });

        Schema::table('leaves', function (Blueprint $table): void {
            $table->unsignedSmallInteger('working_days_count')->nullable()->after('days_count');
        });

        Schema::create('holidays', function (Blueprint $table): void {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('name', 150);
            $table->boolean('is_national')->default(true);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('user_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('title', 160);
            $table->text('message');
            $table->string('action_url', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('brief_comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('client_brief_id')->constrained('client_briefs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brief_comments');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('holidays');

        Schema::table('leaves', function (Blueprint $table): void {
            $table->dropColumn('working_days_count');
        });

        Schema::table('attendances', function (Blueprint $table): void {
            $table->dropColumn(['work_mode', 'clock_in_ip', 'latitude', 'longitude', 'location_label']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'employee_code',
                'phone',
                'employment_type',
                'joined_at',
                'contract_ends_at',
                'annual_leave_quota',
            ]);
        });
    }
};
