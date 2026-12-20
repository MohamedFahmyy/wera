<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_configs')) {
            Schema::create('whatsapp_configs', function (Blueprint $table) {
                $table->id();
                // official = approved templates (/messages/template), unofficial = plain text (/messages/text)
                $table->string('mode', 20)->default('official');
                $table->text('api_key')->nullable();
                $table->string('instance_id', 64)->nullable();
                $table->string('language', 16)->default('en_US');
                // template name per message kind, e.g. {"otp_register": "login_code"}
                $table->json('templates')->nullable();
                $table->boolean('status')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('verify_manages', 'phone_otp_channel')) {
            Schema::table('verify_manages', function (Blueprint $table) {
                // How phone OTPs are delivered: sms (gateway) or whatsapp
                $table->string('phone_otp_channel', 20)->default('sms');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_configs');

        if (Schema::hasColumn('verify_manages', 'phone_otp_channel')) {
            Schema::table('verify_manages', function (Blueprint $table) {
                $table->dropColumn('phone_otp_channel');
            });
        }
    }
};
