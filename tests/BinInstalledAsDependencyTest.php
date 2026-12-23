<?php

declare(strict_types=1);

namespace voku\tests;

/**
 * @internal
 */
final class BinInstalledAsDependencyTest extends \PHPUnit\Framework\TestCase
{
    public function testBinUsesTheAutoloaderOfTheProject(): void
    {
        $root = \dirname(__DIR__);
        $project = \sys_get_temp_dir() . '/phpdoctor-bin-' . \bin2hex(\random_bytes(8));
        $binDirectory = $project . '/vendor/voku/phpdoctor/bin';

        try {
            static::assertTrue(\mkdir($binDirectory, 0755, true));
            static::assertTrue(\copy($root . '/bin/phpdoctor', $binDirectory . '/phpdoctor'));
            static::assertTrue(\copy($root . '/bin/phpdoctor.php', $binDirectory . '/phpdoctor.php'));
            static::assertNotFalse(\file_put_contents(
                $project . '/vendor/autoload.php',
                '<?php return require ' . \var_export($root . '/vendor/autoload.php', true) . ';'
            ));
            static::assertNotFalse(\file_put_contents(
                $project . '/example.php',
                "<?php\n\nfunction phpdoctor_bin_example(\$foo) { return 1; }\n"
            ));

            \exec(
                \escapeshellarg(\PHP_BINARY)
                . ' ' . \escapeshellarg($binDirectory . '/phpdoctor')
                . ' analyse ' . \escapeshellarg($project . '/example.php') . ' 2>&1',
                $output,
                $exitCode
            );
            $output = \implode("\n", $output);

            static::assertStringContainsString('missing return type for phpdoctor_bin_example()', $output);
            static::assertStringContainsString('2 errors detected.', $output);
            static::assertSame(1, $exitCode, $output);
        } finally {
            foreach ([
                $binDirectory . '/phpdoctor',
                $binDirectory . '/phpdoctor.php',
                $project . '/vendor/autoload.php',
                $project . '/example.php',
            ] as $file) {
                if (\is_file($file)) {
                    \unlink($file);
                }
            }

            foreach ([
                $binDirectory,
                $project . '/vendor/voku/phpdoctor',
                $project . '/vendor/voku',
                $project . '/vendor',
                $project,
            ] as $directory) {
                if (\is_dir($directory)) {
                    \rmdir($directory);
                }
            }
        }
    }
}
