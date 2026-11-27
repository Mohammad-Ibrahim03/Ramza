<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class MembershipInvoice extends Mailable
{
    public function __construct(public array $receipt) {}

    public function build(): self
    {
        return $this->subject('RAMZA membership invoice '.$this->receipt['number'])
            ->view('mail.membership-invoice');
    }
}
