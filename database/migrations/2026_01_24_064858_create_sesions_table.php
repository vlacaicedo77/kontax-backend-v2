<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('s_seguridad.sesiones', function (Blueprint $table) {
            $table->bigIncrements('id_sesion')->startingValue(1);
            $table->unsignedBigInteger('id_usuario');
            $table->string('token_refresco', 128);
            $table->timestamp('fecha_inicio')->useCurrent();
            $table->timestamp('fecha_ultima_actividad')->useCurrent();
            $table->string('ip_conexion', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('dispositivo', 50)->nullable();
            $table->string('sistema_operativo', 50)->nullable();
            $table->string('navegador', 50)->nullable();
            $table->boolean('es_movil')->default(false);

            $table->foreign('id_usuario')
                  ->references('id_usuario')
                  ->on('s_seguridad.usuarios')
                  ->onDelete('cascade');

            $table->index('id_usuario');
            $table->index('token_refresco');
            $table->index('fecha_ultima_actividad');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sesions');
    }
};
