<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotificationDispatcher
{
    public function notifyComplaintCreated(Complaint $complaint): void
    {
        $setting = NotificationSetting::current();

        if (! $setting->notify_on_created) {
            return;
        }

        $complaint->loadMissing(['creator']);

        $url = route('complaints.show', $complaint);
        $typeLabel = strtoupper((string) ($complaint->complaint_type ?? 'reguler'));
        $subject = "[Complain Baru] {$complaint->complaint_number} - {$complaint->customer_name}";
        $body = implode("\n", [
            '*NOTIFIKASI COMPLAIN BARU*',
            "No. Dokumen : {$complaint->complaint_number}",
            "Tipe Keluhan: {$typeLabel}",
            "Customer    : {$complaint->customer_name}",
            'Project     : '.($complaint->project_name ?: '-'),
            'Diinput oleh: '.($complaint->creator?->name ?? '-'),
            "Deskripsi   : {$complaint->customer_complaint_desc}",
            '',
            "Detail: {$url}",
        ]);

        $targetUsers = User::where('receive_notifications', true)
            ->whereIn('department', ['qc', 'ppic', 'admin'])
            ->get(['email', 'whatsapp_number']);

        $this->dispatchAll(
            $setting,
            $subject,
            $body,
            $targetUsers->pluck('email')->filter()->all(),
            $targetUsers->pluck('whatsapp_number')->filter()->all(),
        );
    }

    public function notifyApprovalRequested(Complaint $complaint, string $documentType = 'form_complain'): void
    {
        $setting = NotificationSetting::current();

        if (! $setting->notify_on_approval_request) {
            return;
        }

        $docLabel = $documentType === 'form_closing' ? 'Form Closing Complain' : 'Form Customer Complain';
        $url = route('complaints.show', $complaint);
        $subject = "[Permintaan Approval] {$docLabel} - {$complaint->complaint_number}";
        $body = implode("\n", [
            '*PERMINTAAN APPROVAL DOKUMEN*',
            "Dokumen     : {$docLabel}",
            "No. Dokumen : {$complaint->complaint_number}",
            "Customer    : {$complaint->customer_name}",
            'Project     : '.($complaint->project_name ?: '-'),
            'Status      : Menunggu Tanda Tangan / Persetujuan',
            '',
            "Silakan tinjau & setujui di: {$url}",
        ]);

        $targetUsers = User::where('receive_notifications', true)
            ->whereIn('department', ['qc', 'gudang', 'director_sales', 'director_operation', 'director_finance', 'finance', 'admin'])
            ->get(['email', 'whatsapp_number']);

        $this->dispatchAll(
            $setting,
            $subject,
            $body,
            $targetUsers->pluck('email')->filter()->all(),
            $targetUsers->pluck('whatsapp_number')->filter()->all(),
        );
    }

    public function notifyComplaintClosed(Complaint $complaint): void
    {
        $setting = NotificationSetting::current();

        if (! $setting->notify_on_closed) {
            return;
        }

        $complaint->loadMissing(['creator', 'picDepartment']);

        $url = route('complaints.show', $complaint);
        $subject = "[Complain Selesai / Closed] {$complaint->complaint_number} - {$complaint->customer_name}";
        $body = implode("\n", [
            '*NOTIFIKASI COMPLAIN SELESAI (CLOSED)*',
            "No. Dokumen   : {$complaint->complaint_number}",
            "Customer      : {$complaint->customer_name}",
            'Project       : '.($complaint->project_name ?: '-'),
            'Departemen PIC: '.($complaint->picDepartment?->name ?? '-'),
            'Penyelesaian  : '.strtoupper(str_replace('_', ' ', (string) ($complaint->resolution_type ?? '-'))),
            '',
            "Detail: {$url}",
        ]);

        $targetEmails = [];
        $targetPhones = [];

        if ($complaint->creator && $complaint->creator->receive_notifications) {
            if (filled($complaint->creator->email)) {
                $targetEmails[] = $complaint->creator->email;
            }
            if (filled($complaint->creator->whatsapp_number)) {
                $targetPhones[] = $complaint->creator->whatsapp_number;
            }
        }

        $this->dispatchAll($setting, $subject, $body, $targetEmails, $targetPhones);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function sendTestWhatsApp(string $target): array
    {
        $setting = NotificationSetting::current();

        if (! filled($setting->wa_api_url)) {
            return ['ok' => false, 'message' => 'URL WhatsApp API belum diisi.'];
        }

        $message = "Tes Koneksi WhatsApp API berhasil!\nAplikasi: ".config('app.name')."\nWaktu: ".now()->format('d/m/Y H:i:s');

        try {
            $this->sendWhatsAppMessage($setting, $target, $message);

            return ['ok' => true, 'message' => "Pesan tes WhatsApp berhasil dikirim ke {$target}."];
        } catch (Throwable $e) {
            Log::warning('Test WhatsApp gagal', ['error' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'Gagal mengirim WA: '.$e->getMessage()];
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function sendTestEmail(string $target): array
    {
        $setting = NotificationSetting::current();

        if (! filled($setting->mail_host) || ! filled($setting->mail_username)) {
            return ['ok' => false, 'message' => 'Konfigurasi SMTP (Host & Username) belum lengkap.'];
        }

        $subject = '[Tes Notifikasi] '.config('app.name');
        $body = "Tes koneksi Email SMTP ({$setting->email_provider}) berhasil!\nWaktu: ".now()->format('d/m/Y H:i:s');

        try {
            $this->sendEmailMessage($setting, [$target], $subject, $body);

            return ['ok' => true, 'message' => "Email tes berhasil dikirim ke {$target}."];
        } catch (Throwable $e) {
            Log::warning('Test Email gagal', ['error' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'Gagal mengirim Email: '.$e->getMessage()];
        }
    }

    /**
     * @param  list<string>  $extraEmails
     * @param  list<string>  $extraPhones
     */
    protected function dispatchAll(
        NotificationSetting $setting,
        string $subject,
        string $body,
        array $extraEmails = [],
        array $extraPhones = [],
    ): void {
        if ($setting->wa_enabled && filled($setting->wa_api_url)) {
            $waRecipients = array_values(array_unique(array_filter(
                array_merge($setting->parsedWaRecipients(), $extraPhones),
                fn (?string $phone): bool => is_string($phone) && trim($phone) !== '',
            )));

            foreach ($waRecipients as $target) {
                try {
                    $this->sendWhatsAppMessage($setting, trim($target), $body);
                } catch (Throwable $e) {
                    Log::warning('Gagal kirim notifikasi WA', [
                        'target' => $target,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        if ($setting->email_enabled && filled($setting->mail_host) && filled($setting->mail_username)) {
            $recipients = array_values(array_unique(array_filter(
                array_merge($setting->parsedEmailRecipients(), $extraEmails),
                fn (?string $email): bool => is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
            )));

            if ($recipients !== []) {
                try {
                    $this->sendEmailMessage($setting, $recipients, $subject, $body);
                } catch (Throwable $e) {
                    Log::warning('Gagal kirim notifikasi Email', [
                        'recipients' => $recipients,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected function sendWhatsAppMessage(NotificationSetting $setting, string $target, string $message): void
    {
        $url = (string) $setting->wa_api_url;
        $token = (string) ($setting->wa_api_token ?? '');

        $response = match ($setting->wa_provider) {
            'fonnte' => Http::timeout(10)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post($url, [
                    'target' => $target,
                    'message' => $message,
                ]),
            'wablas' => Http::timeout(10)
                ->withHeaders(['Authorization' => $token])
                ->post($url, [
                    'phone' => $target,
                    'message' => $message,
                ]),
            'ultramsg' => Http::timeout(10)
                ->asForm()
                ->post($url, [
                    'token' => $token,
                    'to' => $target,
                    'body' => $message,
                ]),
            default => Http::timeout(10)
                ->when($token !== '', fn ($req) => $req->withToken($token))
                ->post($url, [
                    'target' => $target,
                    'phone' => $target,
                    'message' => $message,
                    'sender' => $setting->wa_sender_number,
                ]),
        };

        if ($response->failed()) {
            throw new \RuntimeException("HTTP {$response->status()}: ".$response->body());
        }
    }

    /**
     * @param  list<string>  $recipients
     */
    protected function sendEmailMessage(NotificationSetting $setting, array $recipients, string $subject, string $body): void
    {
        $scheme = match ($setting->mail_encryption) {
            'ssl' => 'smtps',
            default => 'smtp',
        };

        $mailer = Mail::build([
            'transport' => 'smtp',
            'scheme' => $scheme,
            'host' => $setting->mail_host,
            'port' => $setting->mail_port ?: 587,
            'username' => $setting->mail_username,
            'password' => $setting->mail_password,
            'timeout' => 15,
        ]);

        $fromAddress = $setting->mail_from_address ?: $setting->mail_username;
        $fromName = $setting->mail_from_name ?: config('app.name', 'Customer Complaint System');

        $mailer->raw($body, function ($mail) use ($recipients, $subject, $fromAddress, $fromName): void {
            $mail->from($fromAddress, $fromName)
                ->to($recipients)
                ->subject($subject);
        });
    }
}
