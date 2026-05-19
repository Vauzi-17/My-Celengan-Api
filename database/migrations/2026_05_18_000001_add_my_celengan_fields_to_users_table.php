<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable()->after('name');
            }

            if (! Schema::hasColumn('users', 'photo_url')) {
                $table->string('photo_url')->nullable()->after('password');
            }

            if (! Schema::hasColumn('users', 'saldo')) {
                $table->integer('saldo')->default(0)->after('photo_url');
            }

            if (! Schema::hasColumn('users', 'total_income')) {
                $table->integer('total_income')->default(0)->after('saldo');
            }

            if (! Schema::hasColumn('users', 'total_expense')) {
                $table->integer('total_expense')->default(0)->after('total_income');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $columns = ['username', 'photo_url', 'saldo', 'total_income', 'total_expense'];

            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
