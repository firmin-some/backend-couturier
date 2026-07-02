<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            // app | email | whatsapp | sms
            $table->enum('canal', ['app', 'email', 'whatsapp', 'sms'])->default('app')->after('type');
            $table->timestamp('envoye_le')->nullable()->after('lu');
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn(['canal', 'envoye_le']);
        });
    }
};