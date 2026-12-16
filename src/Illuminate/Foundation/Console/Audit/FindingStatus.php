<?php

namespace Illuminate\Foundation\Console\Audit;

enum FindingStatus: string
{
    /** The checked version is affected. */
    case Affected = 'affected';

    /** An upstream advisory that the register does not mention yet. */
    case Untriaged = 'untriaged';

    /** The checked version cannot be compared with the release that has the fix. */
    case Undetermined = 'undetermined';
}
