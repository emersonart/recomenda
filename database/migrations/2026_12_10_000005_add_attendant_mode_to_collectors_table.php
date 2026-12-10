<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collectors', function (Blueprint $table) {
            $table->string('attendant_mode', 20)->default('ask')->after('color');
            $table->foreignId('fixed_attendant_id')
                ->nullable()
                ->after('attendant_mode')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('collectors', function (Blueprint $table) {
            $table->dropConstrainedForeignId('fixed_attendant_id');
            $table->dropColumn('attendant_mode');
        });
    }
};
