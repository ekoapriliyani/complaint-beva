<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();

            // WhatsApp API Configuration
            $table->boolean('wa_enabled')->default(false);
            $table->string('wa_provider', 30)->default('fonnte'); // fonnte, wablas, ultramsg, custom
            $table->string('wa_api_url')->nullable();
            $table->text('wa_api_token')->nullable();
            $table->string('wa_sender_number', 50)->nullable();
            $table->text('wa_default_recipients')->nullable(); // comma-separated numbers / group IDs

            // Email SMTP / API Configuration (Gmail, Office 365, Custom)
            $table->boolean('email_enabled')->default(false);
            $table->string('email_provider', 30)->default('gmail'); // gmail, office365, custom
            $table->string('mail_host')->nullable();
            $table->unsignedSmallInteger('mail_port')->default(587);
            $table->string('mail_encryption', 10)->default('tls'); // tls, ssl, none
            $table->string('mail_username')->nullable();
            $table->text('mail_password')->nullable();
            $table->string('mail_from_address')->nullable();
            $table->string('mail_from_name')->nullable();
            $table->text('email_default_recipients')->nullable(); // comma-separated emails

            // Event Triggers
            $table->boolean('notify_on_created')->default(true);
            $table->boolean('notify_on_approval_request')->default(true);
            $table->boolean('notify_on_closed')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
