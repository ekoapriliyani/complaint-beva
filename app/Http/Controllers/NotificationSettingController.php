<?php

namespace App\Http\Controllers;

use App\Models\NotificationSetting;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationSettingController extends Controller
{
    public function index(): View
    {
        $this->authorizeAccess();

        $setting = NotificationSetting::current();

        return view('settings.notifications', compact('setting'));
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorizeAccess();

        $validated = $request->validate([
            'wa_enabled' => ['nullable', 'boolean'],
            'wa_provider' => ['required', 'in:fonnte,wablas,ultramsg,custom'],
            'wa_api_url' => ['nullable', 'url', 'max:255'],
            'wa_api_token' => ['nullable', 'string', 'max:1000'],
            'wa_sender_number' => ['nullable', 'string', 'max:50'],
            'wa_default_recipients' => ['nullable', 'string', 'max:2000'],

            'email_enabled' => ['nullable', 'boolean'],
            'email_provider' => ['required', 'in:gmail,office365,custom'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['required', 'in:tls,ssl,none'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:1000'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
            'email_default_recipients' => ['nullable', 'string', 'max:2000'],

            'notify_on_created' => ['nullable', 'boolean'],
            'notify_on_approval_request' => ['nullable', 'boolean'],
            'notify_on_closed' => ['nullable', 'boolean'],
        ]);

        $setting = NotificationSetting::current();

        $updateData = [
            'wa_enabled' => $request->boolean('wa_enabled'),
            'wa_provider' => $validated['wa_provider'],
            'wa_api_url' => $validated['wa_api_url'] ?? null,
            'wa_sender_number' => $validated['wa_sender_number'] ?? null,
            'wa_default_recipients' => $validated['wa_default_recipients'] ?? null,

            'email_enabled' => $request->boolean('email_enabled'),
            'email_provider' => $validated['email_provider'],
            'mail_host' => $validated['mail_host'] ?? null,
            'mail_port' => $validated['mail_port'] ?? 587,
            'mail_encryption' => $validated['mail_encryption'],
            'mail_username' => $validated['mail_username'] ?? null,
            'mail_from_address' => $validated['mail_from_address'] ?? null,
            'mail_from_name' => $validated['mail_from_name'] ?? null,
            'email_default_recipients' => $validated['email_default_recipients'] ?? null,

            'notify_on_created' => $request->boolean('notify_on_created'),
            'notify_on_approval_request' => $request->boolean('notify_on_approval_request'),
            'notify_on_closed' => $request->boolean('notify_on_closed'),
        ];

        // Pertahankan token/password lama jika field dikosongkan saat update
        if (filled($validated['wa_api_token'] ?? null)) {
            $updateData['wa_api_token'] = $validated['wa_api_token'];
        }

        if (filled($validated['mail_password'] ?? null)) {
            $updateData['mail_password'] = $validated['mail_password'];
        }

        $setting->update($updateData);

        return back()->with('success', 'Pengaturan Notifikasi WhatsApp & Email berhasil disimpan.');
    }

    public function testWhatsApp(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $this->authorizeAccess();

        $validated = $request->validate([
            'test_wa_target' => ['required', 'string', 'max:100'],
        ]);

        $result = $dispatcher->sendTestWhatsApp($validated['test_wa_target']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function testEmail(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $this->authorizeAccess();

        $validated = $request->validate([
            'test_email_target' => ['required', 'email', 'max:255'],
        ]);

        $result = $dispatcher->sendTestEmail($validated['test_email_target']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    protected function authorizeAccess(): void
    {
        $user = auth()->user();
        $allowed = $user && ($user->canAccess('users.manage') || $user->canAccess('departments.manage'));
        abort_unless($allowed, 403, 'Anda tidak memiliki hak akses untuk mengatur notifikasi.');
    }
}
