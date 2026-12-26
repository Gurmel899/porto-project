<?php

namespace App\Services;

use App\Models\ContactMessage;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mime\Exception\ExceptionInterface as MimeException;

class ContactResponder
{
    public function enabled(): bool
    {
        $settings = config('mail.mailers.'.config('mail.default'), []);
        if (($settings['transport'] ?? null) !== 'smtp') {
            return false;
        }

        if (strtolower((string) ($settings['host'] ?? '')) === 'smtp.gmail.com') {
            return filled($settings['username'] ?? null) && filled($settings['password'] ?? null);
        }

        return filled($settings['host'] ?? null) && (int) ($settings['port'] ?? 0) > 0;
    }

    public function send(ContactMessage $contact, int $userId, string $body, string $submission): string
    {
        if (! $this->enabled()) {
            return 'disabled';
        }

        $reply = $contact->replies()->firstOrCreate(['submission' => $submission], ['user_id' => $userId, 'body' => $body]);
        if (! $reply->wasRecentlyCreated) {
            return 'duplicate';
        }

        $subject = 'Re: '.preg_replace('/[\r\n]+/', ' ', $contact->subject);
        try {
            $sent = Mail::raw($body, function (Message $message) use ($contact, $subject) {
                $message->to($contact->email)->subject($subject);
            });
            $reply->status = $sent ? 'sent' : 'failed';
        } catch (TransportExceptionInterface|MimeException $exception) {
            // Provider messages may include addresses, authentication details or message contents.
            Log::error('Pengiriman balasan email gagal.', ['exception_type' => $exception::class]);
            $reply->status = 'failed';
        }
        $reply->save();

        return $reply->status;
    }
}
