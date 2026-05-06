<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveSmartlockAccountFromHouseholdersTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('householders', 'smartlock_account')) {
            return;
        }

        Schema::table('householders', function (Blueprint $table) {
            $table->dropColumn('smartlock_account');
        });
    }

    public function down()
    {
        if (Schema::hasColumn('householders', 'smartlock_account')) {
            return;
        }

        Schema::table('householders', function (Blueprint $table) {
            $table->json('smartlock_account')->nullable()->comment('deprecated smart lock account credentials');
        });
    }
}
