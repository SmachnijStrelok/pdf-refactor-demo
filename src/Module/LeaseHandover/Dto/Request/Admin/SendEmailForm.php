<?php

namespace App\Module\LeaseHandover\Dto\Request\Admin;

use App\Module\LeaseHandover\Enum\HandoverType;

class SendEmailForm
{
    public ?HandoverType $type = null;
    public bool $attachPdf = false;
    public ?string $recipient = null;
}
