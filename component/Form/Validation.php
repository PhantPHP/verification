<?php

declare(strict_types=1);

namespace Phant\Verification\Form;

use Phant\Verification\Form\Error\Collection;
use Psr\Http\Message\UploadedFileInterface;

class Validation implements \Stringable
{
    private Collection $errors;

    public function __construct(
        private readonly string $requiredMessage = '%s is required',
        private readonly string $invalidMessage = '%s is not valid',
    ) {
        $this->errors = new Collection();
    }

    public function addError(
        Error|string $error
    ): void {
        if (is_string($error)) {
            $error = new Error($error);
        }

        $this->errors->add($error);
    }

    public function hasErrors(): bool
    {
        return $this->errors->getNbItems() > 0;
    }

    public function getErrors(): Collection
    {
        return $this->errors;
    }

    public function __toString(): string
    {
        return (string) $this->errors;
    }

    public function text(
        mixed $value,
        string $label,
        bool $required = true,
        ?string $regex = null
    ): ?string {
        if ($this->isEmpty($value)) {
            return $this->emptyValue($label, $required);
        }

        if (!is_string($value)) {
            return $this->invalidValue($label);
        }

        $text = trim($value);

        if (null !== $regex && 1 !== preg_match($regex, $text)) {
            $this->invalidValue($label);

            return null;
        }

        return $text;
    }

    /**
     * @param string[] $removedChars
     */
    public function integer(
        mixed $value,
        string $label,
        bool $required = true,
        ?int $min = null,
        ?int $max = null,
        array $removedChars = [],
    ): ?int {
        $value = $this->removeChars($value, $removedChars);

        if ($this->isEmpty($value)) {
            return $this->emptyValue($label, $required);
        }

        $integer = match (true) {
            is_int($value) => $value,
            is_string($value) && 1 === preg_match('/^-?\d+$/', trim($value)) => filter_var(trim($value), FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE),
            default => null,
        };

        if (null === $integer) {
            return $this->invalidValue($label);
        }

        if (null !== $min && $integer < $min) {
            return $this->invalidValue($label);
        }

        if (null !== $max && $integer > $max) {
            return $this->invalidValue($label);
        }

        return $integer;
    }

    /**
     * @param string[] $removedChars
     */
    public function decimal(
        mixed $value,
        string $label,
        bool $required = true,
        ?float $min = null,
        ?float $max = null,
        array $removedChars = [],
    ): ?float {
        $value = $this->removeChars($value, $removedChars);

        if ($this->isEmpty($value)) {
            return $this->emptyValue($label, $required);
        }

        $decimal = match (true) {
            is_int($value), is_float($value) => (float) $value,
            is_string($value) && 1 === preg_match('/^-?(\d+([.,]\d+)?|[.,]\d+)$/', trim($value)) => (float) str_replace(',', '.', trim($value)),
            default => null,
        };

        if (null === $decimal) {
            return $this->invalidValue($label);
        }

        if (null !== $min && $decimal < $min) {
            return $this->invalidValue($label);
        }

        if (null !== $max && $decimal > $max) {
            return $this->invalidValue($label);
        }

        return $decimal;
    }

    public function boolean(
        mixed $value,
        string $label,
        bool $required = true
    ): ?bool {
        if ($this->isEmpty($value)) {
            return $this->emptyValue($label, $required);
        }

        if (is_bool($value)) {
            return $value;
        }

        $boolean = match (true) {
            1 === $value => true,
            0 === $value => false,
            is_string($value) => match (strtolower(trim($value))) {
                '1', 'true', 'on', 'oui', 'yes' => true,
                '0', 'false', 'off', 'non', 'no' => false,
                default => null,
            },
            default => null,
        };

        return $boolean ?? $this->invalidValue($label);
    }

    /**
     * @param null|array<int|string> $allowedKeys
     *
     * @return null|array<mixed>
     */
    public function array(
        mixed $value,
        string $label,
        bool $required = true,
        ?int $maxDepth = null,
        ?array $allowedKeys = null
    ): ?array {
        if ($this->isEmpty($value)) {
            return $this->emptyValue($label, $required);
        }

        if (!is_array($value)) {
            return $this->invalidValue($label);
        }

        if (null !== $maxDepth && $this->exceedsDepth($value, $maxDepth)) {
            return $this->invalidValue($label);
        }

        if (null !== $allowedKeys) {
            $forbiddenKeys = array_diff(array_keys($value), $allowedKeys);

            if ([] !== $forbiddenKeys) {
                $this->invalidValue($label);

                return null;
            }
        }

        return $value;
    }

    /**
     * @param null|string[] $allowedExtensions
     */
    public function file(
        mixed $value,
        string $label,
        bool $required = true,
        ?array $allowedExtensions = null,
        ?int $maxSize = null
    ): ?UploadedFileInterface {
        if ($this->isEmpty($value)) {
            return $this->emptyValue($label, $required);
        }

        if (!$value instanceof UploadedFileInterface) {
            return $this->invalidValue($label);
        }

        if (null !== $allowedExtensions) {
            $extension = strtolower(pathinfo($value->getClientFilename() ?? '', PATHINFO_EXTENSION));

            if (!in_array($extension, array_map(strtolower(...), $allowedExtensions), true)) {
                return $this->invalidValue($label);
            }
        }

        if (null !== $maxSize && (null === $value->getSize() || $value->getSize() > $maxSize)) {
            $this->invalidValue($label);

            return null;
        }

        return $value;
    }

    /**
     * @template T of \BackedEnum
     *
     * @param class-string<T> $enumClass
     *
     * @return null|T
     */
    public function enum(
        mixed $value,
        string $label,
        string $enumClass,
        bool $required = true
    ): ?\BackedEnum {
        if (is_int($value)) {
            $value = (string) $value;
        }

        $code = $this->text($value, $label, $required);

        if (null === $code) {
            return null;
        }

        return $enumClass::tryFrom($code) ?? $this->invalidValue($label);
    }

    /**
     * @param array<mixed> $value
     */
    private function exceedsDepth(array $value, int $maxDepth): bool
    {
        foreach ($value as $item) {
            if (is_array($item) && ($maxDepth <= 1 || $this->exceedsDepth($item, $maxDepth - 1))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string[] $removedChars
     */
    private function removeChars(mixed $value, array $removedChars): mixed
    {
        if (!is_string($value) || [] === $removedChars) {
            return $value;
        }

        return str_replace($removedChars, '', $value);
    }

    private function isEmpty(mixed $value): bool
    {
        return match (true) {
            null === $value => true,
            is_string($value) => '' === trim($value),
            is_array($value) => [] === $value,
            $value instanceof UploadedFileInterface => UPLOAD_ERR_NO_FILE === $value->getError(),
            default => false,
        };
    }

    private function emptyValue(string $label, bool $required): null
    {
        if ($required) {
            $this->addError(sprintf($this->requiredMessage, $label));
        }

        return null;
    }

    private function invalidValue(string $label): null
    {
        $this->addError(sprintf($this->invalidMessage, $label));

        return null;
    }
}
