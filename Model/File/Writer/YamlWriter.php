<?php
/**
 * Copyright © semaio GmbH. All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */

namespace Semaio\ConfigImportExport\Model\File\Writer;

use Magento\Framework\App\Filesystem\DirectoryList;
use Symfony\Component\Yaml\Dumper;
use Symfony\Component\Yaml\Yaml;

class YamlWriter extends AbstractWriter
{
    /**
     * @param string $filename
     * @param array  $data
     *
     * @return void
     */
    protected function _write($filename, array $data)
    {
        // Prepare data
        if (true === $this->getIsHierarchical()) {
            $flags = 0;
            $flags |= Yaml::DUMP_OBJECT;

            $content = (new Dumper(2))->dump($data, 5, 0, $flags);
        } else {
            $content = $this->generateYaml($data);
        }

        // Write data to file
        $tmpDirectory = $this->getFilesystem()->getDirectoryWrite(DirectoryList::ROOT);
        $tmpDirectory->writeFile($filename, $content);
        $this->getOutput()->writeln(sprintf(
            '<info>Wrote: %s settings to file %s</info>',
            count($data),
            $tmpDirectory->getAbsolutePath($filename)
        ));
    }

    /**
     * @return string
     */
    public function getFileExtension()
    {
        return 'yaml';
    }

    /**
     * Custom format with nice headers only for flat structure available
     *
     * @param array $data
     *
     * @return string
     */
    private function generateYaml(array $data)
    {
        $fileContent = [];
        $header = [];
        foreach ($data as $path => $scopes) {
            $paths = explode('/', $path);
            if (!isset($header[$paths[0]])) {
                $header[$paths[0]] = true;
                $length = strlen($paths[0]) + 2;
                $fileContent[] = PHP_EOL . $this->getIndentation($length, '#') . PHP_EOL . '# ' . $paths[0] . PHP_EOL . $this->getIndentation($length, '#');
            }

            $fileContent[] = $path . ':';
            foreach ($scopes as $scope => $scopeValues) {
                $fileContent[] = $this->getIndentation(2) . $scope . ':';
                foreach ($scopeValues as $scopeId => $value) {
                    $fileContent[] = $this->getIndentation(4) . $scopeId . ': ' . $this->prepareValue($value);
                }
            }
        }

        // The file ends with a line break, otherwise a block scalar at the end loses its last line break.
        return implode(PHP_EOL, $fileContent) . PHP_EOL;
    }

    /**
     * @param int    $length
     * @param string $string
     *
     * @return string
     */
    private function getIndentation($length, $string = ' ')
    {
        return str_repeat($string, $length);
    }

    /**
     * Write the value in a way that gives back exactly the same string when the file is imported again.
     *
     * @param mixed $value
     *
     * @return string
     */
    private function prepareValue($value)
    {
        if ($value === null) {
            return '';
        }

        $value = (string) $value;

        // Only plain integers come back unchanged without quotes. Other numeric strings would be read as
        // numbers and lose their notation, e.g. "5.00" => 5, "+49123" => 49123 or "1e3" => 1000.
        if ($value === (string) (int) $value) {
            return $value;
        }

        if ($this->needsEscapeSequences($value)) {
            return Yaml::dump($value);
        }

        if (strpos($value, "\n") === false) {
            return '\'' . str_replace('\'', '\'\'', $value) . '\'';
        }

        return $this->fitsIntoBlock($value) ? $this->toBlock($value) : Yaml::dump($value);
    }

    /**
     * Carriage returns, other control characters and bytes that are no valid UTF-8 can only be written
     * with escape sequences (or base64 encoded), so these values are left to the Symfony dumper.
     *
     * @param string $value
     *
     * @return bool
     */
    private function needsEscapeSequences($value)
    {
        if (preg_match('//u', $value) !== 1) {
            return true;
        }

        return preg_match('/[\x00-\x08\x0B-\x1F\x7F\x{85}\x{2028}\x{2029}]/u', $value) === 1;
    }

    /**
     * A block scalar can neither keep spaces in a blank first line nor, in this file layout, more than
     * one line break at the end.
     *
     * @param string $value
     *
     * @return bool
     */
    private function fitsIntoBlock($value)
    {
        $firstLine = strstr($value, "\n", true);

        return trim($firstLine) !== '' && substr($value, -2) !== "\n\n";
    }

    /**
     * @param string $value
     *
     * @return string
     */
    private function toBlock($value)
    {
        $lines = explode("\n", $value);

        // "|-" drops the line break after the last line, "|" keeps exactly one.
        $chomping = '-';
        if (end($lines) === '') {
            array_pop($lines);
            $chomping = '';
        }

        // The indentation of the block is detected from its first line. It has to be given when that
        // line starts with a space: four spaces more than the scope id the block belongs to.
        $indentation = $lines[0][0] === ' ' ? '4' : '';

        foreach ($lines as &$line) {
            if ($line !== '') {
                $line = $this->getIndentation(8) . $line;
            }
        }
        unset($line);

        return '|' . $indentation . $chomping . "\n" . implode("\n", $lines);
    }
}
