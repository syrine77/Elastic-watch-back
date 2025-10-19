<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('access_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('rfid')->index();
            $table->unsignedBigInteger('badge_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_name')->nullable(); // Nom de l'utilisateur au moment de la tentative
            $table->datetime('attempted_at')->index();
            $table->string('sens'); // 'in' ou 'out'
            $table->unsignedBigInteger('port_id')->index();
            $table->string('port_label')->nullable(); // Label du port au moment de la tentative
            $table->enum('attempt_type', ['UNAUTHORIZED_PORT', 'BADGE_NOT_FOUND', 'BADGE_INACTIVE'])->index();
            $table->text('description')->nullable();
            $table->json('context')->nullable(); // Informations supplémentaires (authorized ports, etc.)
            $table->enum('severity', ['LOW', 'MEDIUM', 'HIGH'])->default('MEDIUM');
            $table->timestamps();

            // Index composés pour les requêtes fréquentes
            $table->index(['attempted_at', 'port_id']);
            $table->index(['badge_id', 'attempted_at']);
            $table->index(['user_id', 'attempted_at']);
            $table->index(['attempt_type', 'attempted_at']);

            // Clés étrangères
            $table->foreign('badge_id')->references('id')->on('badges')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('port_id')->references('id')->on('badge_ports')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('access_attempts');
    }
};