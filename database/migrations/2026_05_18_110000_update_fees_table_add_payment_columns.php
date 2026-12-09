<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fees', function (Blueprint $table) {
            if (!Schema::hasColumn('fees', 'amount_paid')) {
                $table->decimal('amount_paid', 8, 2)->default(0)->after('value');
            }

            if (!Schema::hasColumn('fees', 'status')) {
                $table->enum('status', ['pending', 'paid'])->default('pending')->after('amount_paid');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fees', function (Blueprint $table) {
            if (Schema::hasColumn('fees', 'status')) {
                $table->dropColumn('status');
            }

            if (Schema::hasColumn('fees', 'amount_paid')) {
                $table->dropColumn('amount_paid');
            }
        });
    }
};
