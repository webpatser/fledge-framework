<?php

namespace Illuminate\Foundation\Console\Audit;

enum RegisterStatus: string
{
    /** Applies to installed versions below "fixed_in". */
    case Fixed = 'fixed';

    /** Never applies. */
    case NotAffected = 'not-affected';

    /** Applies to every version. */
    case Affected = 'affected';
}
