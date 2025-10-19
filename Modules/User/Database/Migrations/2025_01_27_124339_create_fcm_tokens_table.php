<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('fcm_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Links to the users table
            $table->string('fcm_token')->unique(); // FCM token
            $table->timestamps(); // Optional for tracking
        });
    }

    public function down()
    {
        Schema::dropIfExists('fcm_tokens');
    }
};
