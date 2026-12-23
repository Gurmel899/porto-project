<?php

namespace App\Services;

use App\Models\ContactMessage;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ContactResponder
{
    public function enabled(): bool
    {
        return config('mail.mailers.'.config('mail.default').'.transport') === 'smtp';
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
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            $reply->status = 'failed';
        }
        $reply->save();

        return $reply->status;
    }
}
