<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Services\EmailNotificationService;
use App\Support\ActivityLogger;
use App\Support\EnvWriter;
use App\Support\ServiceException;
use Illuminate\Http\Request;

class EmailSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings.email', [
            'smtp' => config('ticketing.smtp'),
            'logs' => EmailLog::latest('id')->paginate(15),
        ]);
    }

    public function update(Request $request)
    {
        $d = $request->validate([
            'host' => ['required', 'string', 'max:190'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'username' => ['nullable', 'string', 'max:190'],
            'password' => ['nullable', 'string', 'max:190'],
            'encryption' => ['required', 'in:tls,ssl,none'],
            'from_address' => ['required', 'email', 'max:190'],
            'from_name' => ['required', 'string', 'max:150'],
        ]);

        $values = [
            'MAIL_HOST' => $d['host'], 'MAIL_PORT' => $d['port'], 'MAIL_USERNAME' => $d['username'] ?? '',
            'MAIL_ENCRYPTION' => $d['encryption'], 'MAIL_FROM_ADDRESS' => $d['from_address'], 'MAIL_FROM_NAME' => $d['from_name'],
        ];
        // Blank password keeps the existing secret
        if (filled($d['password'] ?? null)) {
            $values['MAIL_PASSWORD'] = $d['password'];
        }

        EnvWriter::set($values);
        ActivityLogger::log('email_config_updated', null, 'SMTP configuration updated (credentials stored in .env)');

        return back()->with('success', 'SMTP configuration saved to the environment file.');
    }

    public function test(Request $request, EmailNotificationService $emails)
    {
        $d = $request->validate(['to' => ['required', 'email']]);

        try {
            $emails->sendTest($d['to']);
        } catch (\Throwable $e) {
            throw new ServiceException('Test email failed: '.$e->getMessage(), 422);
        }

        return back()->with('success', 'Test email sent to '.$d['to'].'.');
    }
}
