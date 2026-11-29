<?php

namespace App\Mail;

use App\Models\HigherEducationInstitution;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent when a university's HEI Admin creates a staff account. The link lets the person
 * choose their own password; nobody else ever knows it.
 *
 * Not queued: the HEI Admin should see at once whether the email could be sent.
 */
class StaffInvitation extends Mailable
{
    public function __construct(
        public User $staff,
        public HigherEducationInstitution $institution,
        public string $roleLabel,
        public string $link,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your NACVS staff account at '.$this->institution->name);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.staff-invitation', with: ['days' => User::INVITATION_DAYS]);
    }
}
