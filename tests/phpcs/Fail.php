<?php

declare(strict_types=1);

namespace TheFrosty\Fixture;

/**
 * Class Fail
 * Breaks the TheFrostyCodingStandard standard on purpose; CI expects these errors.
 */
class Fail
{

    private string $name = 'World';

    public string $greeting = 'Hello';

    private function name(): string
    {
        return $this->name;
    }

    public function greet(): string
    {
        return self::GREETING . $this->greeting . $this->name();
    }

    // StrictCall: in_array() without the strict argument. UnusedVariable: $unused is never read.
    public function isGreeting(string $value): bool
    {
        $unused = $value;

        return in_array($value, [$this->greeting]);
    }

    // ParenthesesAroundNew: PHP 8.4 allows new self()->greet() without the wrapping parentheses.
    public function greetAgain(): string
    {
        return (new self())->greet();
    }

    // ClassStructure: constants belong above properties and methods.
    public const string GREETING = 'Hello';

    // ReservedConstantName: PHP 8.6 deprecates class constants with this name.
    public const string NAMESPACE = 'fixture/v1';
}
