<?php

namespace App\Mail;

use App\Models\GroupSetting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MembershipApproved extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public User $member) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You're in: welcome to ".GroupSetting::current()->name);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.membership-approved',
            with: ['groupName' => GroupSetting::current()->name, 'url' => url('/')],
        );
    }
}
