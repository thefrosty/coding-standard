<?php

declare(strict_types=1);

namespace TheFrostyCodingStandard\Sniffs\PHP;

use PHP_CodeSniffer\Config;
use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;
use PHP_CodeSniffer\Util\Tokens;
use function explode;
use function in_array;
use function is_numeric;
use function trim;
use function version_compare;
use const PHP_VERSION;

/**
 * Reports the parentheses around a `new` expression that is dereferenced, e.g. `(new Foo())->bar()`.
 * PHP 8.4 allows `new Foo()->bar()`: https://wiki.php.net/rfc/new_without_parentheses
 * The PhpStorm inspection is "Parentheses around the 'new' call can be omitted".
 *
 * The check only runs when the lowest PHP version a project supports is 8.4 or later: the minimum of
 * PHPCompatibility's `testVersion` when it is set, otherwise PHPCS's `php_version`, otherwise the PHP running PHPCS.
 */
class ParenthesesAroundNewSniff implements Sniff
{

    public const CODE_UNNECESSARY = 'Unnecessary';

    private const MESSAGE = "Parentheses around the 'new' call can be omitted (PHP 8.4+), e.g. new Foo()->bar().";

    private const MIN_PHP_VERSION = '8.4';

    private const MIN_PHP_VERSION_ID = 80400;

    private const CONFIG_TEST_VERSION = 'testVersion';

    private const CONFIG_PHP_VERSION = 'php_version';

    private const TEST_VERSION_SEPARATOR = '-';

    private const CONSTRUCTOR_PARENTHESES = '()';

    /**
     * Tokens that can follow `(new Foo())` and dereference it without the parentheses in PHP 8.4.
     */
    private const DEREFERENCE_TOKENS = [
        T_OBJECT_OPERATOR,
        T_NULLSAFE_OBJECT_OPERATOR,
        T_DOUBLE_COLON,
        T_OPEN_SQUARE_BRACKET,
        T_OPEN_PARENTHESIS,
    ];

    /**
     * Tokens before an opening parenthesis that make it a call, a language construct or a dynamic class name, not
     * parentheses wrapping an expression.
     */
    private const CALL_TOKENS = [
        T_STRING,
        T_VARIABLE,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
        T_SELF,
        T_STATIC,
        T_PARENT,
        T_NEW,
        T_CLOSE_PARENTHESIS,
        T_CLOSE_SQUARE_BRACKET,
        T_CLOSE_CURLY_BRACKET,
        T_ISSET,
        T_EMPTY,
        T_EVAL,
        T_EXIT,
        T_UNSET,
        T_LIST,
        T_ARRAY,
        T_USE,
        T_FN,
        T_FUNCTION,
        T_DECLARE,
    ];

    /**
     * Tokens that make up a class name in `new Foo`, `new \Ns\Foo` or `new namespace\Foo`.
     */
    private const NAME_PART_TOKENS = [
        T_STRING,
        T_NS_SEPARATOR,
        T_NAMESPACE,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
    ];

    /**
     * Single tokens that name the class in `new self`, `new static`, `new parent` or `new $class`.
     */
    private const CLASS_NAME_TOKENS = [
        T_SELF,
        T_STATIC,
        T_PARENT,
        T_VARIABLE,
    ];

    /**
     * Tokens that can sit between `new` and an anonymous class's `class` keyword.
     */
    private const ANON_CLASS_MODIFIER_TOKENS = [
        T_READONLY,
        T_ATTRIBUTE,
    ];

    private ?bool $enabled = null;

    /**
     * Returns the tokens this sniff listens for.
     * @return array<int|string>
     */
    public function register(): array
    {
        return [T_OPEN_PARENTHESIS];
    }

    /**
     * Reports parentheses that only wrap a dereferenced `new` expression.
     * @param File $phpcsFile The file being scanned.
     * @param int $stackPtr The position of the opening parenthesis.
     */
    public function process(File $phpcsFile, $stackPtr): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        $tokens = $phpcsFile->getTokens();
        $opener = $tokens[$stackPtr];
        if (isset($opener['parenthesis_owner']) || !isset($opener['parenthesis_closer'])) {
            return;
        }

        $previous = $phpcsFile->findPrevious(Tokens::$emptyTokens, $stackPtr - 1, null, true);
        if ($previous !== false && in_array($tokens[$previous]['code'], self::CALL_TOKENS, true)) {
            return;
        }

        $newPtr = $phpcsFile->findNext(Tokens::$emptyTokens, $stackPtr + 1, null, true);
        if ($newPtr === false || $tokens[$newPtr]['code'] !== T_NEW) {
            return;
        }

        $closer = $opener['parenthesis_closer'];
        $next = $phpcsFile->findNext(Tokens::$emptyTokens, $closer + 1, null, true);
        if ($next === false || !in_array($tokens[$next]['code'], self::DEREFERENCE_TOKENS, true)) {
            return;
        }

        $expression = $this->newExpressionEnd($phpcsFile, $newPtr);
        if ($expression === null) {
            return;
        }

        [$endPtr, $needsConstructorParentheses] = $expression;
        $last = $phpcsFile->findPrevious(Tokens::$emptyTokens, $closer - 1, null, true);
        if ($last !== $endPtr) {
            return;
        }

        $fixable = $this->onlyWhitespace($phpcsFile, $stackPtr + 1, $newPtr)
            && $this->onlyWhitespace($phpcsFile, $endPtr + 1, $closer);
        if (!$fixable) {
            $phpcsFile->addError(self::MESSAGE, $stackPtr, self::CODE_UNNECESSARY);

            return;
        }

        $fix = $phpcsFile->addFixableError(self::MESSAGE, $stackPtr, self::CODE_UNNECESSARY);
        if (!$fix) {
            return;
        }

        $phpcsFile->fixer->beginChangeset();
        for ($i = $stackPtr; $i < $newPtr; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        for ($i = $endPtr + 1; $i <= $closer; $i++) {
            $phpcsFile->fixer->replaceToken($i, '');
        }

        if ($needsConstructorParentheses) {
            $phpcsFile->fixer->addContent($endPtr, self::CONSTRUCTOR_PARENTHESES);
        }

        $phpcsFile->fixer->endChangeset();
    }

    /**
     * Whether the lowest PHP version the project supports allows `new Foo()->bar()`.
     */
    private function isEnabled(): bool
    {
        if ($this->enabled !== null) {
            return $this->enabled;
        }

        $testVersion = Config::getConfigData(self::CONFIG_TEST_VERSION);
        if ($testVersion !== null && trim((string) $testVersion) !== '') {
            $minimum = trim(explode(self::TEST_VERSION_SEPARATOR, (string) $testVersion)[0]);
            $this->enabled = $minimum !== '' && version_compare($minimum, self::MIN_PHP_VERSION, '>=');

            return $this->enabled;
        }

        $phpVersion = Config::getConfigData(self::CONFIG_PHP_VERSION);
        if (is_numeric($phpVersion)) {
            $this->enabled = (int) $phpVersion >= self::MIN_PHP_VERSION_ID;

            return $this->enabled;
        }

        $this->enabled = version_compare(PHP_VERSION, self::MIN_PHP_VERSION, '>=');

        return $this->enabled;
    }

    /**
     * Finds where the `new` expression starting at $newPtr ends.
     * Returns the last token of the expression and whether constructor parentheses must be added when the wrapping
     * parentheses go, or null for a `new` this sniff doesn't handle (e.g. `new (expr)`).
     * @param File $phpcsFile The file being scanned.
     * @param int $newPtr The position of the `new` keyword.
     * @return array{0: int, 1: bool}|null
     */
    private function newExpressionEnd(File $phpcsFile, int $newPtr): ?array
    {
        $tokens = $phpcsFile->getTokens();
        $ptr = $phpcsFile->findNext(Tokens::$emptyTokens, $newPtr + 1, null, true);

        while ($ptr !== false && in_array($tokens[$ptr]['code'], self::ANON_CLASS_MODIFIER_TOKENS, true)) {
            $after = $tokens[$ptr]['code'] === T_ATTRIBUTE ? ($tokens[$ptr]['attribute_closer'] ?? null) : $ptr;
            if ($after === null) {
                return null;
            }

            $ptr = $phpcsFile->findNext(Tokens::$emptyTokens, $after + 1, null, true);
        }

        if ($ptr === false) {
            return null;
        }

        if ($tokens[$ptr]['code'] === T_ANON_CLASS) {
            return isset($tokens[$ptr]['scope_closer']) ? [$tokens[$ptr]['scope_closer'], false] : null;
        }

        if (in_array($tokens[$ptr]['code'], self::NAME_PART_TOKENS, true)) {
            // PHPCS 3 splits `\Ns\Foo` into separator and string tokens; PHPCS 4 keeps it as one name token.
            while (isset($tokens[$ptr + 1]) && in_array($tokens[$ptr + 1]['code'], self::NAME_PART_TOKENS, true)) {
                $ptr++;
            }
        } elseif (!in_array($tokens[$ptr]['code'], self::CLASS_NAME_TOKENS, true)) {
            return null;
        }

        $afterName = $phpcsFile->findNext(Tokens::$emptyTokens, $ptr + 1, null, true);
        if ($afterName !== false && $tokens[$afterName]['code'] === T_OPEN_PARENTHESIS) {
            $argumentsCloser = $tokens[$afterName]['parenthesis_closer'] ?? null;

            return $argumentsCloser !== null ? [$argumentsCloser, false] : null;
        }

        return [$ptr, true];
    }

    /**
     * Whether every token from $start up to (not including) $end is whitespace.
     * @param File $phpcsFile The file being scanned.
     * @param int $start The first position to check.
     * @param int $end The position to stop before.
     */
    private function onlyWhitespace(File $phpcsFile, int $start, int $end): bool
    {
        $tokens = $phpcsFile->getTokens();
        for ($i = $start; $i < $end; $i++) {
            if ($tokens[$i]['code'] !== T_WHITESPACE) {
                return false;
            }
        }

        return true;
    }
}
