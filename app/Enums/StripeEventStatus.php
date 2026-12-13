<?php

namespace App\Enums;

enum StripeEventStatus: string
{
    case Pending = 'pending';
    case Processed = 'processed';
    case Skipped = 'skipped';
    case Failed = 'failed';
}
