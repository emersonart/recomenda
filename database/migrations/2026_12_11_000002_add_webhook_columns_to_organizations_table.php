<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('detractor_webhook_url', 500)->nullable()->after('name');
            $table->text('detractor_webhook_secret')->nullable()->after('detractor_webhook_url');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['detractor_webhook_url', 'detractor_webhook_secret']);
        });
    }
};
