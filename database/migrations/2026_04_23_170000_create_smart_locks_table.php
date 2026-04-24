<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSmartLocksTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('smart_locks')) {
            return;
        }

        Schema::create('smart_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->enum('unlock_type', ['password', 'fingerprint', 'card', 'ekey']);
            $table->string('key_id')->nullable()->comment('Dinh danh eKey cua khach thue tren TTLock');
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->enum('status', ['active', 'revoked', 'frozen'])->default('active');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('smart_locks');
    }
}
