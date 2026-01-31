<?php

namespace App\Mail;

use App\Models\Garage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class GarageRegistrationSubmittedToAdmin extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Garage $garage)
    {
    }

    public function build(): self
    {
        return $this
            ->subject('Nouvelle demande d\'inscription garage')
            ->view('emails.garage_registration_submitted_to_admin');
    }
}
