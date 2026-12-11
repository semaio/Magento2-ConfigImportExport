<?php
/**
 * Copyright © semaio GmbH. All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */

namespace Semaio\ConfigImportExport\Model\File\Reader;

class JsonReader extends AbstractReader
{
    /**
     * @param string $fileName
     *
     * @return mixed
     */
    public function parse($fileName)
    {
        $content = file_get_contents($fileName);
        if ($content === false) {
            throw new \RuntimeException('Could not load content from JSON file: ' . $fileName);
        }

        $content = json_decode($content, true);

        if (0 !== json_last_error()) {
            throw new \RuntimeException('Could not parse JSON file: ' . $fileName . '. ' . json_last_error_msg());
        }

        return is_array($content)
            ? $this->normalize($content)
            : $content;
    }
}
