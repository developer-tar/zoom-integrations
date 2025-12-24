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
        Schema::create('zoom_meetings', function (Blueprint $table) {
            $table->id();
            $table->string('zoom_meeting_id')->unique()->comment('Zoom API meeting ID');
            $table->string('topic')->nullable();
            $table->text('description')->nullable();
            $table->dateTime('start_time')->nullable();
            $table->integer('duration')->nullable()->comment('Duration in minutes');
            $table->string('timezone')->nullable();
            $table->string('password')->nullable()->comment('Meeting password');
            $table->string('join_url')->nullable();
            $table->string('start_url')->nullable()->comment('Host start URL');
            $table->string('host_email')->nullable();
            $table->string('host_id')->nullable();
            $table->json('settings')->nullable()->comment('Meeting settings (chat disabled, recording enabled, etc.)');
            $table->string('status')->nullable()->comment('Meeting status');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade')->comment('Local user who created the meeting');
            $table->timestamps();
            
            $table->index('zoom_meeting_id');
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zoom_meetings');
    }
};
