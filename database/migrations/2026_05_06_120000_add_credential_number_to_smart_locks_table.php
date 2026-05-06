<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCredentialNumberToSmartLocksTable extends Migration
{
    public function up()
    {
        Schema::table('smart_locks', function (Blueprint $table) {
            if (!Schema::hasColumn('smart_locks', 'credential_number')) {
                $table->string('credential_number')->nullable()->after('key_id');
            }
        });
    }

    public function down()
    {
        Schema::table('smart_locks', function (Blueprint $table) {
            if (Schema::hasColumn('smart_locks', 'credential_number')) {
                $table->dropColumn('credential_number');
            }
        });
    }
}
