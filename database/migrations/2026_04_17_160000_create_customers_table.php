<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomersTable extends Migration
{
    public function up()
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
            $table->string('name', 100);
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('id_card', 20)->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['active', 'inactive', 'deleted'])->default('active');
            $table->timestamps();

            $table->index(['room_id', 'status']);
            $table->index(['room_id', 'phone']);
            $table->index(['room_id', 'email']);
            $table->index(['room_id', 'id_card']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('customers');
    }
}
