<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class BladeRawOutputTest extends TestCase
{
    #[Test]
    public function it_does_not_allow_raw_blade_output_in_views(): void
    {
        $viewsPath = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'resources'.DIRECTORY_SEPARATOR.'views';

        $this->assertDirectoryExists($viewsPath);

        $matches = [];

        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($viewsPath, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($it as $file) {
            /** @var \SplFileInfo $file */
            if (! $file->isFile()) {
                continue;
            }

            $path = $file->getPathname();
            if (! str_ends_with($path, '.blade.php')) {
                continue;
            }

            $contents = file_get_contents($path);
            if ($contents === false) {
                continue;
            }

            if (str_contains($contents, '{!!')) {
                $matches[] = $path;
            }
        }

        $this->assertSame([], $matches, "Raw Blade output '{!! !!}' found in: \n".implode("\n", $matches));
    }
}
