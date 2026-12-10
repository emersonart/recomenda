<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('organization_id')->after('id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('admin')->after('email');
            $table->string('code', 20)->nullable()->after('role');
            $table->boolean('active')->default(true)->after('code');

            $table->unique(['organization_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['organization_id', 'code']);
            $table->dropConstrainedForeignId('organization_id');
            $table->dropColumn(['role', 'code', 'active']);
        });
    }
};
