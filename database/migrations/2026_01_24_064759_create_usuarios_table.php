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
        Schema::create('s_seguridad.usuarios', function (Blueprint $table) {
            $table->bigIncrements('id_usuario')->startingValue(1);
            $table->integer('id_estado_usuario')->default(1);
            $table->integer('id_tipo_identificacion')->nullable();
            $table->string('numero_identificacion', 50)->unique();
            $table->string('nombre_completo', 200);
            $table->string('razon_social', 300)->nullable();
            $table->string('nombre_comercial', 300)->nullable();
            $table->string('identificacion_representante_legal', 50)->nullable();
            $table->string('nombre_completo_representante_legal', 200)->nullable();
            $table->string('email', 200)->unique();
            $table->string('telefono_movil', 20)->nullable();
            $table->string('contrasenia', 512);
            $table->string('salt', 128);
            $table->timestamp('fecha_creacion_contrasenia')->useCurrent();
            $table->string('contrasenia_anterior', 512)->nullable();
            $table->integer('intentos_fallidos_contrasenia')->default(0);
            $table->timestamp('fecha_ultimo_intento_contrasenia')->nullable();
            $table->timestamp('fecha_creacion')->useCurrent();

            $table->index('id_estado_usuario');
            $table->index('numero_identificacion');
            $table->index('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};
