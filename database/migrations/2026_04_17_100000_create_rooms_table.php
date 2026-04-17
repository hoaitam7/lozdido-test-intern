<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoomsTable extends Migration
{
    public function up()
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('block_id')->constrained('blocks')->onDelete('cascade');
            $table->foreignId('householder_id')->constrained('householders')->onDelete('cascade');
            $table->string('room_number', 20);
            $table->integer('floor')->nullable();
            $table->decimal('area', 10, 2)->nullable();
            $table->decimal('price', 15, 0)->nullable();
            $table->enum('status', ['available', 'maintenance', 'occupied', 'deleted'])->default('available');
            $table->integer('limit')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('rooms');
    }
}
