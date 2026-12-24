<?php
declare(strict_types=1);

namespace App\Test\TestCase;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Statically scans the application for layer violations.
 *
 * Self-contained: it only reads source files with the PHP tokenizer.
 * To exempt a file from every rule, add it to ALLOWED with a reason.
 */
final class ArchitectureTest extends TestCase
{
    public const RULES = [
        'no-service',
        'controllers-do-not-build-queries',
        'controllers-do-not-open-transactions',
        'domain-is-pure',
        'templates-do-not-query',
        'core-does-not-import-infrastructure',
    ];

    /**
     * Vendor SDKs and HTTP clients that only src/Infrastructure may use. src/UseCase and
     * src/Domain reach them through a port (an interface in src/UseCase/Port).
     * Add the SDKs your project uses.
     *
     * @var list<string>
     */
    public const VENDOR_SDK_NAMESPACES = [
        'Aws',
        'Google\Cloud',
        'Stripe',
        'Twilio',
        'GuzzleHttp',
        'Symfony\Component\HttpClient',
        'Cake\Http\Client',
    ];

    /**
     * Project-relative path => reason. Listed files are skipped by every rule.
     *
     * @var array<string, string>
     */
    public const ALLOWED = [
        // Legacy code from before the kit (2026-12-24). Remove each entry once the file is refactored.
        'src/Service/DashboardStatsService.php' => 'Legacy: split into Table finders (and a UseCase only if a criterion applies)',
        'src/Service/UserRoleManager.php' => 'Legacy: split into UsersTable/RolesTable methods or a UseCase, by what each method does',
        'src/Command/TwoFactorResetCommand.php' => 'Legacy: select()/where() to move into a UsersTable finder',
        'src/Controller/AppController.php' => 'Legacy: where() to move into a Table finder',
        'src/Controller/PermissionsController.php' => 'Legacy: orderBy() to move into a Table finder',
        'src/Controller/ReportsController.php' => 'Legacy: orderBy() to move into a Table finder',
        'src/Controller/RolesController.php' => 'Legacy: orderBy()/select()/groupBy() to move into a RolesTable finder',
    ];

    private const CONTROLLER_DIRS = ['src/Controller', 'src/Command'];

    private const VIEW_DIRS = ['templates', 'src/View/Helper'];

    private const QUERY_METHODS = [
        'where', 'andWhere', 'orWhere', 'select', 'matching', 'notMatching', 'innerJoinWith',
        'leftJoinWith', 'join', 'orderBy', 'order', 'groupBy', 'having', 'selectQuery',
        'updateQuery', 'deleteQuery', 'updateAll', 'deleteAll', 'query',
    ];

    private const QUERY_NAMED_ARGUMENTS = ['conditions', 'order', 'fields', 'select', 'group', 'having', 'join'];

    private const TRANSACTION_METHODS = ['transactional', 'getConnection', 'begin', 'commit', 'rollback'];

    private const QUERY_MESSAGE = 'Query logic (%s) belongs in a Table finder. '
        . "Controllers and commands may only choose what to load (contain, limit on find('list')).";

    private const TRANSACTION_MESSAGE = 'Transactions belong in a Table method (one table) or a UseCase '
        . '(several tables), not in controllers or commands (%s).';

    private const VIEW_MESSAGE = 'Views must not query (%s). '
        . 'Load data in the controller through a finder, or use a Cell.';

    private const CORE_DIRS = ['src/UseCase', 'src/Domain'];

    private const INFRASTRUCTURE_NAMESPACE = 'App\Infrastructure';

    private const INFRASTRUCTURE_MESSAGE = 'src/UseCase and src/Domain depend on ports, not on adapters '
        . 'or vendor SDKs (%s). Declare an interface in src/UseCase/Port, implement it in '
        . 'src/Infrastructure/<Vendor>, and bind them in Application::services().';

    private const GUIDE = 'See .claude/skills/guidelines/cakephp-mvc/SKILL.md ("Where does it go?").';

    private const NO_SERVICE_MESSAGE = "'Service' is not a layer here. Put pure rules in src/Domain, "
        . 'single-table logic in its Table, reusable or multi-table orchestration in src/UseCase.';

    private const DOMAIN_BANNED_NAMESPACES = [
        'Cake\ORM',
        'Cake\Datasource',
        'Cake\Database',
        'Cake\Http',
        'Cake\Controller',
        'Cake\View',
    ];

    public function testNoService(): void
    {
        $v = self::findViolations('no-service', self::root());
        self::assertSame([], $v, self::formatViolations($v));
    }

    public function testControllersDoNotBuildQueries(): void
    {
        $v = self::findViolations('controllers-do-not-build-queries', self::root());
        self::assertSame([], $v, self::formatViolations($v));
    }

    public function testControllersDoNotOpenTransactions(): void
    {
        $v = self::findViolations('controllers-do-not-open-transactions', self::root());
        self::assertSame([], $v, self::formatViolations($v));
    }

    public function testDomainIsPure(): void
    {
        $v = self::findViolations('domain-is-pure', self::root());
        self::assertSame([], $v, self::formatViolations($v));
    }

    public function testTemplatesDoNotQuery(): void
    {
        $v = self::findViolations('templates-do-not-query', self::root());
        self::assertSame([], $v, self::formatViolations($v));
    }

    public function testCoreDoesNotImportInfrastructure(): void
    {
        $v = self::findViolations('core-does-not-import-infrastructure', self::root());
        self::assertSame([], $v, self::formatViolations($v));
    }

    /**
     * @param array<string, string> $allowed Project-relative path => reason.
     * @return list<array{rule: string, file: string, line: int, message: string}>
     */
    public static function findViolations(string $rule, string $root, array $allowed = self::ALLOWED): array
    {
        if (!in_array($rule, self::RULES, true)) {
            throw new InvalidArgumentException(sprintf('Unknown architecture rule "%s".', $rule));
        }

        $root = rtrim($root, '/\\');
        $violations = match ($rule) {
            'no-service' => self::noService($root, $allowed),
            'controllers-do-not-build-queries' => self::scanNames(
                $rule,
                $root,
                $allowed,
                self::CONTROLLER_DIRS,
                self::queryReference(...),
                self::QUERY_MESSAGE,
            ),
            'controllers-do-not-open-transactions' => self::scanNames(
                $rule,
                $root,
                $allowed,
                self::CONTROLLER_DIRS,
                self::transactionReference(...),
                self::TRANSACTION_MESSAGE,
            ),
            'domain-is-pure' => self::domainIsPure($root, $allowed),
            'templates-do-not-query' => self::scanNames(
                $rule,
                $root,
                $allowed,
                self::VIEW_DIRS,
                self::viewQueryReference(...),
                self::VIEW_MESSAGE,
            ),
            'core-does-not-import-infrastructure' => self::scanNames(
                $rule,
                $root,
                $allowed,
                self::CORE_DIRS,
                self::infrastructureReference(...),
                self::INFRASTRUCTURE_MESSAGE,
            ),
            default => [],
        };

        usort($violations, static fn(array $a, array $b): int => [$a['file'], $a['line']] <=> [$b['file'], $b['line']]);

        return $violations;
    }

    /**
     * @param list<array{rule: string, file: string, line: int, message: string}> $violations
     */
    public static function formatViolations(array $violations): string
    {
        if ($violations === []) {
            return '';
        }

        $lines = [];
        foreach ($violations as $violation) {
            $lines[] = sprintf(
                '[%s] %s:%d — %s',
                $violation['rule'],
                $violation['file'],
                $violation['line'],
                $violation['message'],
            );
        }
        $lines[] = self::GUIDE;

        return implode("\n", $lines);
    }

    /**
     * @param array<string, string> $allowed
     * @return list<array{rule: string, file: string, line: int, message: string}>
     */
    private static function noService(string $root, array $allowed): array
    {
        $violations = [];
        foreach (self::phpFiles($root, 'src', $allowed) as $relative => $path) {
            $classLines = [];
            foreach (self::declarations(self::tokens($path)) as [$name, $line]) {
                if (preg_match('/^.+Service$/', $name) === 1) {
                    $classLines[] = $line;
                }
            }

            $byPath = str_contains($relative, 'src/Service/')
                || preg_match('/^.+Service\.php$/', basename($relative)) === 1;
            if ($byPath && $classLines === []) {
                $classLines[] = 1;
            }

            foreach (array_unique($classLines) as $line) {
                $violations[] = self::violation('no-service', $relative, $line, self::NO_SERVICE_MESSAGE);
            }
        }

        return $violations;
    }

    /**
     * @param array<string, string> $allowed
     * @return list<array{rule: string, file: string, line: int, message: string}>
     */
    private static function domainIsPure(string $root, array $allowed): array
    {
        $violations = [];
        foreach (self::phpFiles($root, 'src/Domain', $allowed) as $relative => $path) {
            $tokens = self::tokens($path);
            $namesByLine = [];
            foreach ($tokens as $i => $token) {
                $name = self::impureReference($tokens, $i);
                if ($name !== null && !in_array($name, $namesByLine[$token[2]] ?? [], true)) {
                    $namesByLine[$token[2]][] = $name;
                }
            }
            foreach ($namesByLine as $line => $names) {
                $violations[] = self::violation(
                    'domain-is-pure',
                    $relative,
                    $line,
                    sprintf(
                        'src/Domain must stay free of the ORM, HTTP and views (%s). '
                        . 'Receive plain values or entities as data; let a Table or UseCase load and save.',
                        implode(', ', $names),
                    ),
                );
            }
        }

        return $violations;
    }

    /**
     * @param list<array{0: int|string, 1: string, 2: int}> $tokens
     */
    private static function impureReference(array $tokens, int $i): ?string
    {
        [$id, $text] = $tokens[$i];

        if ($id === T_NAME_QUALIFIED || $id === T_NAME_FULLY_QUALIFIED) {
            $name = ltrim($text, '\\');
            foreach (self::DOMAIN_BANNED_NAMESPACES as $namespace) {
                if ($name === $namespace || str_starts_with($name, $namespace . '\\')) {
                    return $name;
                }
            }

            return null;
        }

        if ($id !== T_STRING) {
            return null;
        }

        if ($text === 'TableRegistry') {
            return $text;
        }

        $previous = self::neighbour($tokens, $i, -1);
        $next = self::neighbour($tokens, $i, 1);
        $isMethodCall = $previous !== null
            && in_array($previous[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true)
            && $next !== null
            && $next[0] === '(';
        if ($isMethodCall && in_array($text, ['fetchTable', 'save', 'delete'], true)) {
            return $text . '()';
        }

        return null;
    }

    /**
     * Reports one violation per file and line, listing every distinct name found there.
     *
     * @param array<string, string> $allowed
     * @param list<string> $dirs
     * @param callable(list<array{0: int|string, 1: string, 2: int}>, int): ?string $detect
     * @param string $message sprintf template receiving the comma-separated names.
     * @return list<array{rule: string, file: string, line: int, message: string}>
     */
    private static function scanNames(
        string $rule,
        string $root,
        array $allowed,
        array $dirs,
        callable $detect,
        string $message,
    ): array {
        $violations = [];
        foreach ($dirs as $dir) {
            foreach (self::phpFiles($root, $dir, $allowed) as $relative => $path) {
                $tokens = self::tokens($path);
                $namesByLine = [];
                foreach ($tokens as $i => $token) {
                    $name = $detect($tokens, $i);
                    if ($name !== null && !in_array($name, $namesByLine[$token[2]] ?? [], true)) {
                        $namesByLine[$token[2]][] = $name;
                    }
                }
                foreach ($namesByLine as $line => $names) {
                    $violations[] = self::violation($rule, $relative, $line, sprintf($message, implode(', ', $names)));
                }
            }
        }

        return $violations;
    }

    /**
     * @param list<array{0: int|string, 1: string, 2: int}> $tokens
     */
    private static function queryReference(array $tokens, int $i): ?string
    {
        if ($tokens[$i][0] !== T_STRING) {
            return null;
        }

        $method = self::methodCall($tokens, $i, self::QUERY_METHODS);
        if ($method !== null) {
            return $method . '()';
        }

        // Named argument: `name:` directly after `(` or `,`. Ternaries, `case`, labels
        // and `match` arms never have that shape, and `::` is a separate token.
        $previous = self::neighbour($tokens, $i, -1);
        $next = self::neighbour($tokens, $i, 1);
        if (
            $previous !== null && in_array($previous[0], ['(', ','], true)
            && $next !== null && $next[0] === ':'
            && in_array($tokens[$i][1], self::QUERY_NAMED_ARGUMENTS, true)
        ) {
            return $tokens[$i][1] . ':';
        }

        return null;
    }

    /**
     * @param list<array{0: int|string, 1: string, 2: int}> $tokens
     */
    private static function transactionReference(array $tokens, int $i): ?string
    {
        [$id, $text] = $tokens[$i];

        if ($id === T_NAME_QUALIFIED || $id === T_NAME_FULLY_QUALIFIED) {
            return str_ends_with($text, '\\ConnectionManager') ? 'ConnectionManager' : null;
        }
        if ($id !== T_STRING) {
            return null;
        }
        if ($text === 'ConnectionManager') {
            return $text;
        }
        $method = self::methodCall($tokens, $i, self::TRANSACTION_METHODS);

        return $method !== null ? $method . '()' : null;
    }

    /**
     * @param list<array{0: int|string, 1: string, 2: int}> $tokens
     */
    private static function viewQueryReference(array $tokens, int $i): ?string
    {
        [$id, $text] = $tokens[$i];

        if ($id === T_NAME_QUALIFIED || $id === T_NAME_FULLY_QUALIFIED) {
            return str_ends_with($text, '\\TableRegistry') ? 'TableRegistry' : null;
        }
        if ($id !== T_STRING) {
            return null;
        }
        if ($text === 'TableRegistry') {
            return $text;
        }

        $method = self::methodCall($tokens, $i, ['fetchTable', 'getTableLocator', 'find']);
        if ($method !== null) {
            return $method . '()';
        }

        // Plain or static calls: `fetchTable(...)`, `TableRegistry::getTableLocator()`.
        $previous = self::neighbour($tokens, $i, -1);
        $next = self::neighbour($tokens, $i, 1);
        if (
            in_array($text, ['fetchTable', 'getTableLocator'], true)
            && $next !== null && $next[0] === '('
            && ($previous === null || !in_array($previous[0], [T_FUNCTION, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true))
        ) {
            return $text . '()';
        }

        return null;
    }

    /**
     * A qualified name inside App\Infrastructure or a vendor SDK namespace.
     *
     * @param list<array{0: int|string, 1: string, 2: int}> $tokens
     */
    private static function infrastructureReference(array $tokens, int $i): ?string
    {
        [$id, $text] = $tokens[$i];
        if ($id !== T_NAME_QUALIFIED && $id !== T_NAME_FULLY_QUALIFIED) {
            return null;
        }

        $name = ltrim($text, '\\');
        foreach ([self::INFRASTRUCTURE_NAMESPACE, ...self::VENDOR_SDK_NAMESPACES] as $namespace) {
            if ($name === $namespace || str_starts_with($name, $namespace . '\\')) {
                return $name;
            }
        }

        return null;
    }

    /**
     * The canonical name when token `$i` is `->name(` or `?->name(` for one of `$names`.
     *
     * @param list<array{0: int|string, 1: string, 2: int}> $tokens
     * @param list<string> $names
     */
    private static function methodCall(array $tokens, int $i, array $names): ?string
    {
        $previous = self::neighbour($tokens, $i, -1);
        $next = self::neighbour($tokens, $i, 1);
        if (
            $previous === null || !in_array($previous[0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true)
            || $next === null || $next[0] !== '('
        ) {
            return null;
        }
        foreach ($names as $name) {
            if (strcasecmp($name, $tokens[$i][1]) === 0) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Class-like declarations as [name, line] pairs.
     *
     * @param list<array{0: int|string, 1: string, 2: int}> $tokens
     * @return list<array{string, int}>
     */
    private static function declarations(array $tokens): array
    {
        $found = [];
        foreach ($tokens as $i => $token) {
            if (!in_array($token[0], [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
                continue;
            }
            $previous = self::neighbour($tokens, $i, -1);
            $next = self::neighbour($tokens, $i, 1);
            if ($previous !== null && $previous[0] === T_DOUBLE_COLON) {
                continue;
            }
            if ($next !== null && $next[0] === T_STRING) {
                $found[] = [$next[1], $next[2]];
            }
        }

        return $found;
    }

    /**
     * Neighbouring significant token (whitespace and comments skipped).
     *
     * @param list<array{0: int|string, 1: string, 2: int}> $tokens
     * @return array{0: int|string, 1: string, 2: int}|null
     */
    private static function neighbour(array $tokens, int $i, int $step): ?array
    {
        for ($j = $i + $step; isset($tokens[$j]); $j += $step) {
            if (!in_array($tokens[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                return $tokens[$j];
            }
        }

        return null;
    }

    /**
     * Tokens normalised to [id|char, text, line], with comments and string
     * contents removed so they never trigger a rule.
     *
     * @return list<array{0: int|string, 1: string, 2: int}>
     */
    private static function tokens(string $path): array
    {
        $source = (string)file_get_contents($path);
        $skip = [T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE];
        $tokens = [];
        $line = 1;
        foreach (token_get_all($source) as $token) {
            if (is_array($token)) {
                if (!in_array($token[0], $skip, true)) {
                    $tokens[] = [$token[0], $token[1], $token[2]];
                }
                $line = $token[2] + substr_count($token[1], "\n");
            } else {
                $tokens[] = [$token, $token, $line];
            }
        }

        return $tokens;
    }

    /**
     * PHP files under `$root/$dir`, as relative path => absolute path, minus allowed files.
     *
     * @param array<string, string> $allowed
     * @return array<string, string>
     */
    private static function phpFiles(string $root, string $dir, array $allowed): array
    {
        $base = $root . '/' . $dir;
        if (!is_dir($base)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            if (!isset($allowed[$relative])) {
                $files[$relative] = $file->getPathname();
            }
        }
        ksort($files);

        return $files;
    }

    /**
     * @return array{rule: string, file: string, line: int, message: string}
     */
    private static function violation(string $rule, string $file, int $line, string $message): array
    {
        return ['rule' => $rule, 'file' => $file, 'line' => $line, 'message' => $message];
    }

    private static function root(): string
    {
        return defined('ROOT') ? ROOT : dirname(__DIR__, 2);
    }
}
