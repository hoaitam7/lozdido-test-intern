<?php

namespace App\Events;

use App\Models\Contract;
use App\Models\Customer;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CustomerCardRequested
{
    use Dispatchable, SerializesModels;

    public $customer;

    public $provider;

    public $contract;

    public $credentialNumber;

    public function __construct(
        Customer $customer,
        string $provider = 'ttlock',
        ?Contract $contract = null,
        string $credentialNumber = ''
    ) {
        $this->customer = $customer;
        $this->provider = $provider;
        $this->contract = $contract;
        $this->credentialNumber = $credentialNumber;
    }
}
