<?php

namespace App\Module\LeaseHandover\Dto\Request\Admin;

use App\Module\LeaseHandover\Enum\HandoverType;

class DownloadHandoverPdfForm
{
    public ?HandoverType $type = null;
}
