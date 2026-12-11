<?php
/**
 * Copyright © semaio GmbH. All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */

namespace Semaio\ConfigImportExport\Test\Unit\Model\File\Reader;

use PHPUnit\Framework\TestCase;
use Semaio\ConfigImportExport\Model\File\Reader\YamlReader;

class YamlReaderTest extends TestCase
{
    /**
     * @var YamlReader
     */
    private $reader;

    /**
     * Set up test class
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->reader = new YamlReader();
    }

    /**
     * @test
     *
     * @dataProvider provideFiles
     */
    public function parse($file): void
    {
        $baseDir = __DIR__ . DIRECTORY_SEPARATOR . 'YamlReaderTest' . DIRECTORY_SEPARATOR . '_files' . DIRECTORY_SEPARATOR;
        $result = $this->reader->parse($baseDir . $file);
        $expectedResult = include $baseDir . 'ex-parse.php';
        $this->assertEquals($expectedResult, $result);
    }

    /**
     * @test
     */
    public function normalizeKeepsEntriesThatLackALevel(): void
    {
        $content = [
            'flat/config/path'     => 'value without scope',
            'flat/config/complete' => ['default' => [0 => 'ABC']],
            'general'              => 'value without group',
            'web'                  => [
                'secure'   => 'value without field',
                'seo'      => ['use_rewrites' => ['default' => [0 => 1]]],
                'unsecure' => null,
            ],
            'catalog' => null,
        ];

        $this->assertSame(
            [
                'flat/config/path'     => 'value without scope',
                'flat/config/complete' => ['default' => [0 => 'ABC']],
                'general'              => 'value without group',
                'web/secure'           => 'value without field',
                'web/seo/use_rewrites' => ['default' => [0 => 1]],
                'web/unsecure'         => null,
                'catalog'              => null,
            ],
            $this->reader->normalize($content)
        );
    }

    /**
     * @return array
     */
    public function provideFiles(): array
    {
        return [
            ['file' => 'fx-test.yaml'],
            ['file' => 'fx-test-hierarchical.yaml'],
        ];
    }
}
