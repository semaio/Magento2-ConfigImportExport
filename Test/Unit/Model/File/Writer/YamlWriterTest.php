<?php
/**
 * Copyright © semaio GmbH. All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */

namespace Semaio\ConfigImportExport\Test\Unit\Model\File\Writer;

use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use PHPUnit\Framework\TestCase;
use Semaio\ConfigImportExport\Model\File\Reader\YamlReader;
use Semaio\ConfigImportExport\Model\File\Writer\YamlWriter;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;

class YamlWriterTest extends TestCase
{
    /**
     * @var string[]
     */
    private $writtenFiles = [];

    /**
     * @test
     */
    public function writeFlatFormat(): void
    {
        $this->createWriter()->write([
            $this->row('general/store_information/name', 'Example'),
            $this->row('general/store_information/phone', '+49123456789'),
            $this->row('carriers/flatrate/active', '1'),
            $this->row('carriers/flatrate/price', '5.00'),
            $this->row('carriers/flatrate/price', '7.50', 'websites', 1),
            $this->row('design/head/includes', "<script>\n  var a = 'b';\n</script>"),
            $this->row('design/footer/absolute_footer', "  indented\nfooter\n"),
            $this->row('design/search_engine_robots/custom_instructions', "User-agent: *\r\nDisallow: /checkout/"),
        ]);

        $expected = <<<'YAML'

#########
# general
#########
general/store_information/name:
  default:
    0: 'Example'
general/store_information/phone:
  default:
    0: '+49123456789'

##########
# carriers
##########
carriers/flatrate/active:
  default:
    0: 1
carriers/flatrate/price:
  default:
    0: '5.00'
  websites:
    1: '7.50'

########
# design
########
design/head/includes:
  default:
    0: |-
        <script>
          var a = 'b';
        </script>
design/footer/absolute_footer:
  default:
    0: |4
          indented
        footer
design/search_engine_robots/custom_instructions:
  default:
    0: "User-agent: *\r\nDisallow: /checkout/"

YAML;

        $this->assertSame($expected, $this->writtenFiles['export/config.yaml']);
    }

    /**
     * @test
     *
     * @dataProvider valueProvider
     */
    public function valueIsUnchangedAfterReadingTheFileAgain($value): void
    {
        // Once as the last value of a file and once followed by another path and a new header.
        $this->assertRoundTrip(['test/value/single' => $value]);
        $this->assertRoundTrip(['test/value/first' => $value, 'test/value/second' => 'ABC', 'other/value/third' => 'DEF']);
    }

    public function valueProvider(): array
    {
        $values = [
            // Numbers and everything that looks like one
            '0', '1', '42', '-5', '-0', '01234', '5.00', '10.0', '.5', '5.', '1e3', '+49123456789', '0x1A', '0b11', '0o17',
            '1_000', '1,5', ' 5', '5 ', '9223372036854775807', '9223372036854775808', '12345678901234567890123',
            // Words with a meaning in YAML
            'true', 'false', 'null', '~', 'yes', 'no', 'on', 'off', '2026-12-11', '12:30:00',
            // Characters with a meaning in YAML
            '', 'Example', 'it\'s', '\'quoted\'', '"double"', 'a: b', '# no comment', '- dash', '[a, b]', '{a: b}', '&anchor', '*alias',
            '!!binary abc', '|', '>', '@at', '`tick`', '%env(VALUE)%', '!!KEEP', 'back\\slash', 'trailing space ', ' leading space',
            "tab\tinside", "nbsp\u{00A0}inside", 'ünïcödé €', str_repeat('long ', 1000),
            // Multiple lines
            "line1\nline2", "line1\nline2\n", "line1\nline2\n\n", "\nempty first line", "  indented first line\nsecond",
            "first\n  indented second line\nthird", "empty\n\nline", "blank\n   \nline", "blank last line\n   ", "   \nblank first line",
            "trailing spaces  \nin lines  ", "\ttab first\n\ttab second", "<script>\n  var a = 'b';\n</script>\n",
            "key: value\n# comment\n- item", "---\n...", "'\n\"",
            // Line endings and characters that need escape sequences
            "windows\r\nline endings", "old mac\rline ending", "bell\x07", "nul\x00byte", "escape\x1b[0m", "next\u{0085}line",
            "line\u{2028}separator", "\xff\xfe no utf-8",
        ];

        $data = ['null' => [null]];
        foreach ($values as $index => $value) {
            $data[$index . ': ' . substr(json_encode($value, JSON_INVALID_UTF8_SUBSTITUTE), 0, 40)] = [$value];
        }

        return $data;
    }

    /**
     * @test
     */
    public function randomValuesAreUnchangedAfterReadingTheFileAgain(): void
    {
        $characters = [' ', ' ', "\n", "\n", "\t", "\r", 'a', 'B', '0', '1', '.', '+', '-', 'e', '\'', '"', ':', '#', '%', '\\', '|', '>', '!', '~'];

        // A fixed seed keeps the values the same on every run.
        mt_srand(20261211);

        $values = [];
        for ($i = 0; $i < 500; $i++) {
            $value = '';
            for ($length = mt_rand(0, 12); $length > 0; $length--) {
                $value .= $characters[mt_rand(0, count($characters) - 1)];
            }
            $values['test/random/value_' . $i] = $value;
        }

        $this->assertRoundTrip($values);
    }

    /**
     * @test
     */
    public function writeHierarchicalFormat(): void
    {
        $writer = $this->createWriter();
        $writer->setIsHierarchical(true);
        $writer->write([
            $this->row('general/store_information/name', 'Example'),
            $this->row('general/store_information/phone', '+49123456789'),
            $this->row('payment/provider/nested/key', "line1\r\nline2"),
            $this->row('short/path', 'only two parts'),
        ]);

        $this->assertSame(
            [
                'general/store_information/name'  => ['default' => [0 => 'Example']],
                'general/store_information/phone' => ['default' => [0 => '+49123456789']],
                'payment/provider/nested/key'     => ['default' => [0 => "line1\r\nline2"]],
                'short/path'                      => ['default' => [0 => 'only two parts']],
            ],
            $this->read($this->writtenFiles['export/config.yaml'])
        );
    }

    /**
     * Write every value for the default scope, read the file with the YAML reader and compare.
     *
     * @param array $values Values by config path
     */
    private function assertRoundTrip(array $values): void
    {
        $rows = [];
        foreach ($values as $path => $value) {
            $rows[] = $this->row($path, $value);
        }

        $this->writtenFiles = [];
        $this->createWriter()->write($rows);
        $content = $this->writtenFiles['export/config.yaml'];
        $result = $this->read($content);

        foreach ($values as $path => $value) {
            $this->assertArrayHasKey($path, $result, $content);
            $actual = $result[$path]['default'][0];

            // The importer hands the value to the database as it is, where it ends up as a string.
            $this->assertSame($value, $actual === null ? null : (string) $actual, 'Path ' . $path . ' in:' . PHP_EOL . $content);
        }
    }

    private function read(string $content): array
    {
        return (new YamlReader())->normalize(Yaml::parse($content));
    }

    /**
     * @param mixed $value
     */
    private function row(string $path, $value, string $scope = 'default', int $scopeId = 0): array
    {
        return ['path' => $path, 'scope' => $scope, 'scope_id' => $scopeId, 'value' => $value];
    }

    private function createWriter(): YamlWriter
    {
        $directory = $this->getMockBuilder(WriteInterface::class)->getMock();
        $directory->method('getAbsolutePath')->willReturnArgument(0);
        $directory->method('writeFile')->willReturnCallback(function ($path, $content) {
            $this->writtenFiles[$path] = $content;

            return strlen($content);
        });

        $filesystem = $this->getMockBuilder(Filesystem::class)->disableOriginalConstructor()->getMock();
        $filesystem->method('getDirectoryWrite')->willReturn($directory);

        $writer = new YamlWriter($filesystem);
        $writer->setOutput($this->getMockBuilder(OutputInterface::class)->getMock());
        $writer->setBaseFilename('');
        $writer->setBaseFilepath('export');

        return $writer;
    }
}
