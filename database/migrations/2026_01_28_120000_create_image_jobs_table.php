<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('image_jobs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('user_id', 128)->index();
            $table->text('prompt');
            $table->string('size', 32);
            $table->string('quality', 16)->default('hd');
            $table->string('status', 32)->index();
            $table->string('z_task_id', 128)->nullable()->index();
            $table->string('request_id', 128)->nullable();
            $table->text('provider_image_url')->nullable();
            $table->string('stored_image_path')->nullable();
            $table->text('stored_image_url')->nullable();
            $table->string('thumb_path')->nullable();
            $table->text('thumb_url')->nullable();
            $table->integer('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('idempotency_key', 128)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->unique(['user_id', 'idempotency_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('image_jobs');
    }
};
