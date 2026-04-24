<?php

namespace App\Events;

use App\Models\Contract;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SmartLockAccessRevocationRequested
{
    use Dispatchable, SerializesModels;

    public $contract;

    public $customerIds;

    public $householderId;

    public function __construct(?Contract $contract = null, array $customerIds = [], ?int $householderId = null)
    {
        $this->contract = $contract;
        $this->customerIds = $customerIds;
        $this->householderId = $householderId ?? ($contract ? $contract->householder_id : null);
    }
}
