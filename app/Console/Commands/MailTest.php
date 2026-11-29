<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailTest extends Command
{
    protected $signature = 'zirak:mail-test {to? : Address to send to (default: the From address)}';

    protected $description = 'Send one test email and say whether the mail server accepted it';

    public function handle(): int
    {
        $to = $this->argument('to') ?: config('mail.from.address');
        try {
            Mail::raw(__('app.mail.test_text', [], 'en'), fn ($message) => $message->to($to)->subject(__('app.mail.test_subject', [], 'en')));
            $this->info('Email check: the mail server ('.config('mail.default').') accepted a test message from '.config('mail.from.address').'.');
        } catch (Throwable $e) {
            $this->warn('Email check FAILED ('.config('mail.default').'): '.substr($e->getMessage(), 0, 200));
        }

        return self::SUCCESS; // never stops a deploy; the result is in the log
    }
}
