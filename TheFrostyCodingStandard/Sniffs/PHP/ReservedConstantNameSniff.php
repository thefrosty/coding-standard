<?php

declare(strict_types=1);

namespace TheFrostyCodingStandard\Sniffs\PHP;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use function end;
use function in_array;
use function strtolower;

/**
 * Reports class, interface, trait and enum constants named `NAMESPACE`, in any case.
 * PHP 8.6 deprecates declaring them, to reserve `Foo::namespace`:
 * https://www.php.net/manual/en/migration86.deprecated.php
 *
 * It runs for every PHP version, because a new name works in all of them. Methods and properties can have the name.
 */
class ReservedConstantNameSniff implements Sniff
{

    public const CODE_FOUND = 'Found';

    private const MESSAGE = 'Declaring a class constant named "%s" is deprecated since PHP 8.6. Say what it is the '
        . 'namespace of, e.g. ROUTE_NAMESPACE or BLOCK_NAMESPACE.';

    private const RESERVED_NAME = 'namespace';

    /**
     * Tokens that open and close a nested value, such as an array with more `=` or `,` tokens in it.
     */
    private const OPENERS = [T_OPEN_PARENTHESIS, T_OPEN_SQUARE_BRACKET, T_OPEN_SHORT_ARRAY];

    private const CLOSERS = [T_CLOSE_PARENTHESIS, T_CLOSE_SQUARE_BRACKET, T_CLOSE_SHORT_ARRAY];

    /**
     * Returns the tokens this sniff listens for.
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_CONST];
    }

    /**
     * Reports the reserved name in a class constant's declaration, which can declare more than one constant.
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the `const` keyword.
     */
    public function process(File $phpcsFile, $stackPtr): void
    {
        $tokens = $phpcsFile->getTokens();
        $scope = end($tokens[$stackPtr]['conditions']);
        if ($scope === false || !isset(Tokens::$ooScopeTokens[$scope])) {
            return;
        }

        $depth = 0;
        $isNamed = false;
        for ($ptr = $stackPtr + 1; isset($tokens[$ptr]) && $tokens[$ptr]['code'] !== T_SEMICOLON; $ptr++) {
            $code = $tokens[$ptr]['code'];
            if (in_array($code, self::OPENERS, true)) {
                $depth++;
            } elseif (in_array($code, self::CLOSERS, true)) {
                $depth--;
            } elseif ($depth === 0 && $code === T_COMMA) {
                $isNamed = false;
            } elseif ($depth === 0 && $code === T_EQUAL && !$isNamed) {
                $isNamed = true;
                $this->checkName($phpcsFile, (int) $phpcsFile->findPrevious(Tokens::$emptyTokens, $ptr - 1, null, true));
            }
        }
    }

    /**
     * Reports the constant's name if it's reserved.
     * @param File $phpcsFile The file being scanned.
     * @param int $namePtr The position of the constant's name.
     */
    private function checkName(File $phpcsFile, int $namePtr): void
    {
        $name = $phpcsFile->getTokens()[$namePtr]['content'];
        if (strtolower($name) === self::RESERVED_NAME) {
            $phpcsFile->addError(self::MESSAGE, $namePtr, self::CODE_FOUND, [$name]);
        }
    }
}
