<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateIotConnectionsTable extends Migration
{
    public function up()
    {
        Schema::create('iot_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('householder_id')->constrained('householders')->cascadeOnDelete();
            $table->enum('provider', ['tuya', 'ttlock']);
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->json('provider_data')->nullable();
            $table->timestamps();

            $table->unique(['householder_id', 'provider']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('iot_connections');
    }
}
