<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddContractIdToCustomersTable extends Migration
{
    public function up()
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('contract_id')
                ->nullable()
                ->after('room_id')
                ->constrained('contracts')
                ->nullOnDelete();

            $table->index(['contract_id', 'status']);
        });
    }

    public function down()
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['contract_id']);
            $table->dropIndex(['contract_id', 'status']);
            $table->dropColumn('contract_id');
        });
    }
}
