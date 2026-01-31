<?php

namespace App\Mail;

use App\Models\Garage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class GarageRejectedToGarage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Garage $garage)
    {
    }

    public function build(): self
    {
        return $this
            ->subject('Votre demande d\'inscription a été refusée')
            ->view('emails.garage_rejected_to_garage');
    }
}
