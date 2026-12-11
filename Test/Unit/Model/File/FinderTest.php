<?php
/**
 * Copyright © semaio GmbH. All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */

namespace Semaio\ConfigImportExport\Test\Unit\Model\File;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Semaio\ConfigImportExport\Model\File\Finder;

class FinderTest extends TestCase
{
    /**
     * @var Finder
     */
    private $finder;

    /**
     * Set up test class
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->finder = new Finder();
    }

    /**
     * @test
     */
    public function find(): void
    {
        $folder = __DIR__ . DIRECTORY_SEPARATOR . 'Finder' . DIRECTORY_SEPARATOR . '_files' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'store' . DIRECTORY_SEPARATOR;

        $finder = new Finder();
        $finder->setFolder($folder);
        $finder->setBaseFolder('base');
        $finder->setEnvironment('dev');
        $finder->setFormat('yaml');
        $finder->setDepth('0');

        $result = $finder->find();

        $this->assertCount(2, $result);
        $this->assertStringContainsString('base.yaml', $result[0]);
        $this->assertStringContainsString('env.yaml', $result[1]);
    }

    /**
     * @test
     */
    public function findReturnsFilesOfAFolderSortedByName(): void
    {
        $folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('semaio-finder-', true);
        $files = [
            'base/z.yaml',
            'base/m.yaml',
            'base/a.yaml',
            'base/vendor/package.yaml',
            'dev/b.yaml',
            'dev/a.yaml',
        ];

        mkdir($folder . '/base/vendor', 0777, true);
        mkdir($folder . '/dev');
        foreach ($files as $file) {
            touch($folder . '/' . $file);
        }

        try {
            $finder = new Finder();
            $finder->setFolder($folder);
            $finder->setBaseFolder('base');
            $finder->setEnvironment('dev');
            $finder->setFormat('yaml');
            $finder->setDepth('>= 0');

            $result = $finder->find();
        } finally {
            foreach ($files as $file) {
                unlink($folder . '/' . $file);
            }
            rmdir($folder . '/base/vendor');
            rmdir($folder . '/base');
            rmdir($folder . '/dev');
            rmdir($folder);
        }

        $this->assertSame(
            [
                $folder . '/base/a.yaml',
                $folder . '/base/m.yaml',
                $folder . '/base/vendor/package.yaml',
                $folder . '/base/z.yaml',
                $folder . '/dev/a.yaml',
                $folder . '/dev/b.yaml',
            ],
            $result
        );
    }

    /**
     * @test
     */
    public function findWithoutBaseFiles(): void
    {
        $folder = __DIR__ . DIRECTORY_SEPARATOR . 'Finder' . DIRECTORY_SEPARATOR . '_files' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'store' . DIRECTORY_SEPARATOR;

        $finder = new Finder();
        $finder->setFolder($folder);
        $finder->setBaseFolder('base2');
        $finder->setEnvironment('dev');
        $finder->setFormat('yaml');
        $finder->setDepth('0');

        $result = $finder->find();

        $this->assertCount(1, $result);
        $this->assertStringContainsString('env.yaml', $result[0]);
    }

    /**
     * @test
     */
    public function findWithoutEnvFiles(): void
    {
        $folder = __DIR__ . DIRECTORY_SEPARATOR . 'Finder' . DIRECTORY_SEPARATOR . '_files' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'store' . DIRECTORY_SEPARATOR;

        $finder = new Finder();
        $finder->setFolder($folder);
        $finder->setBaseFolder('base');
        $finder->setEnvironment('dev2');
        $finder->setFormat('yaml');
        $finder->setDepth('0');

        $result = $finder->find();

        $this->assertCount(1, $result);
        $this->assertStringContainsString('base.yaml', $result[0]);
    }

    /**
     * @test
     */
    public function findFilesRecursively(): void
    {
        $folder = __DIR__ . DIRECTORY_SEPARATOR . 'Finder' . DIRECTORY_SEPARATOR . '_files' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'store' . DIRECTORY_SEPARATOR;

        $finder = new Finder();
        $finder->setFolder($folder);
        $finder->setBaseFolder('base');
        $finder->setEnvironment('dev');
        $finder->setFormat('yaml');
        $finder->setDepth('>= 0');

        $result = $finder->find();

        $this->assertCount(3, $result);
    }

    /**
     * @test
     */
    public function findSortsALinkedFileByItsOwnPath(): void
    {
        $folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('semaio-finder-', true);
        $target = $folder . '/shared.yaml';
        $link = $folder . '/base/b.yaml';

        mkdir($folder . '/base', 0777, true);
        mkdir($folder . '/dev');
        touch($folder . '/base/a.yaml');
        touch($folder . '/base/c.yaml');
        touch($target);
        $linked = @symlink($target, $link);

        try {
            $finder = new Finder();
            $finder->setFolder($folder);
            $finder->setBaseFolder('base');
            $finder->setEnvironment('dev');
            $finder->setFormat('yaml');
            $finder->setDepth('0');

            $result = $linked ? $finder->find() : [];
        } finally {
            if ($linked) {
                unlink($link);
            }
            unlink($target);
            unlink($folder . '/base/a.yaml');
            unlink($folder . '/base/c.yaml');
            rmdir($folder . '/base');
            rmdir($folder . '/dev');
            rmdir($folder);
        }

        if (!$linked) {
            $this->markTestSkipped('Symbolic links cannot be created here.');
        }

        // The file it points to would come after "c.yaml".
        $this->assertSame(
            [
                $folder . '/base/a.yaml',
                $folder . '/base/b.yaml',
                $folder . '/base/c.yaml',
            ],
            $result
        );
    }

    /**
     * @test
     */
    public function setEnvironment(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $folder = __DIR__ . DIRECTORY_SEPARATOR . 'Finder' . DIRECTORY_SEPARATOR . '_files' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'store' . DIRECTORY_SEPARATOR;
        $this->finder->setFolder($folder);
        $this->finder->setEnvironment('abc');
    }

    /**
     * @test
     */
    public function setFolder(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $folder = __DIR__ . DIRECTORY_SEPARATOR . 'Finder' . DIRECTORY_SEPARATOR . '_files' . DIRECTORY_SEPARATOR . 'test';
        $this->finder->setFolder($folder);
    }
}
