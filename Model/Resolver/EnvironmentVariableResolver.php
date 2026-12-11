<?php
/**
 * Copyright © semaio GmbH. All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */

namespace Semaio\ConfigImportExport\Model\Resolver;

use Semaio\ConfigImportExport\Exception\UnresolveableValueException;
use Symfony\Component\Console\Question\Question;

class EnvironmentVariableResolver extends AbstractResolver
{
    /**
     * Placeholders that are resolved: the name has at least three characters A-Z, 0-9 or _ and does not
     * start with the prefix of a server variable.
     */
    private const RESOLVED_PLACEHOLDER = '/\%env\((?!PHP_|HTTP_|SERVER_|SCRIPT_|QUERY_|DOCUMENT_)([A-Z0-9\_]{3,})\)\%/';

    private const ANY_PLACEHOLDER = '/\%env\([^()]*\)\%/';

    /**
     * Resolve the config value if it's an environment variable reference.
     *
     * @param string|null $value
     * @param string|null $configPath
     *
     * @return string|null
     *
     * @throws UnresolveableValueException
     */
    public function resolve($value, $configPath = null)
    {
        if ($value === null) {
            return null;
        }

        $value = (string) $value;

        $this->pointOutPlaceholdersThatStay($value, $configPath);

        return preg_replace_callback(
            self::RESOLVED_PLACEHOLDER,
            function ($matches) use ($configPath) {
                $resolvedValue = getenv($matches[1]);
                if ($resolvedValue !== false) {
                    return $resolvedValue;
                }

                if ($this->canPrompt()) {
                    return $this->getQuestionHelper()->ask($this->getInput(), $this->getOutput(), new Question($configPath . ': '));
                }

                throw new UnresolveableValueException(sprintf('Environment variable %s does not exist', $matches[1]));
            },
            $value
        );
    }

    /**
     * Whether a missing value may be asked for.
     */
    private function canPrompt(): bool
    {
        if (!$this->isAttachedToConsole()) {
            return false;
        }

        // The option is a string when it is given with a value, e.g. "--prompt-missing-env-vars=false".
        $option = $this->getInput()->getOption('prompt-missing-env-vars');
        $enabled = filter_var($option, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $option;

        return $enabled && $this->getInput()->isInteractive();
    }

    /**
     * A placeholder with a name that is not resolved stays in the value and is imported as text.
     * That is easy to miss, so a note says which placeholder it is.
     *
     * @param string      $value
     * @param string|null $configPath
     */
    private function pointOutPlaceholdersThatStay($value, $configPath): void
    {
        if (!$this->isAttachedToConsole() || !preg_match_all(self::ANY_PLACEHOLDER, $value, $matches)) {
            return;
        }

        foreach (array_unique($matches[0]) as $placeholder) {
            if (preg_match(self::RESOLVED_PLACEHOLDER, $placeholder)) {
                continue;
            }

            $this->getOutput()->writeln(sprintf(
                '<comment>NOTE: %s%s is imported as it is. Only names with at least three characters A-Z, 0-9 or _ '
                . 'that do not start with PHP_, HTTP_, SERVER_, SCRIPT_, QUERY_ or DOCUMENT_ are resolved.</comment>',
                $placeholder,
                $configPath === null ? '' : ' in ' . $configPath
            ));
        }
    }

    /**
     * @inheritDoc
     */
    public function supports($value, $configPath = null): bool
    {
        return str_contains((string) $value, '%env(');
    }
}
