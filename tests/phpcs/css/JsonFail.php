<?php

declare(strict_types=1);

namespace TheFrosty\Fixture\Css;

/**
 * Class JsonFail
 * Has "css" and "js" in its path, which the standard's exclude patterns must not match; CI expects an error.
 */
class JsonFail
{

    // UnusedVariable: $unused is never read.
    public function name(): string
    {
        $unused = 'World';

        return 'Hello';
    }
}
