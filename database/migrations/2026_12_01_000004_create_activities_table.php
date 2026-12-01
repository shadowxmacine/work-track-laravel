<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->date('logged_date')->index();
            $table->text('title');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 30)->default('Proses')->index();
            $table->text('detail');
            $table->text('edit_reason')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->text('completion_proof')->nullable();
            $table->string('proof_file', 255)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
