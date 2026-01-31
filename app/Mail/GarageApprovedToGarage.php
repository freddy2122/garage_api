<?php

namespace App\Mail;

use App\Models\Garage;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class GarageApprovedToGarage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Garage $garage)
    {
    }

    public function build(): self
    {
        return $this
            ->subject('Votre compte garage a été validé')
            ->view('emails.garage_approved_to_garage');
    }
}
