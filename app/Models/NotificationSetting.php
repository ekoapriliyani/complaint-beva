<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationSetting extends Model
{
    protected $fillable = [
        'wa_enabled',
        'wa_provider',
        'wa_api_url',
        'wa_api_token',
        'wa_sender_number',
        'wa_default_recipients',
        'email_enabled',
        'email_provider',
        'mail_host',
        'mail_port',
        'mail_encryption',
        'mail_username',
        'mail_password',
        'mail_from_address',
        'mail_from_name',
        'email_default_recipients',
        'notify_on_created',
        'notify_on_approval_request',
        'notify_on_closed',
    ];

    protected function casts(): array
    {
        return [
            'wa_enabled' => 'boolean',
            'wa_api_token' => 'encrypted',
            'email_enabled' => 'boolean',
            'mail_port' => 'integer',
            'mail_password' => 'encrypted',
            'notify_on_created' => 'boolean',
            'notify_on_approval_request' => 'boolean',
            'notify_on_closed' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return self::firstOrCreate([], [
            'wa_provider' => 'fonnte',
            'wa_api_url' => 'https://api.fonnte.com/send',
            'email_provider' => 'gmail',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_from_name' => config('app.name', 'Customer Complaint System'),
        ]);
    }

    /**
     * @return list<string>
     */
    public function parsedWaRecipients(): array
    {
        return $this->parseList($this->wa_default_recipients);
    }

    /**
     * @return list<string>
     */
    public function parsedEmailRecipients(): array
    {
        return array_values(array_filter(
            $this->parseList($this->email_default_recipients),
            fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        ));
    }

    /**
     * @return list<string>
     */
    protected function parseList(?string $raw): array
    {
        if (! filled($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('trim', preg_split('/[\r\n,;]+/', $raw) ?: []),
            fn (string $item): bool => $item !== '',
        )));
    }
}
