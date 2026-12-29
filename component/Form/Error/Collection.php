<?php

declare(strict_types=1);

namespace Phant\Verification\Form\Error;

use Phant\Verification\Form\Error;

/**
 * @extends \Phant\DataStructure\Abstract\Collection<Error>
 */
class Collection extends \Phant\DataStructure\Abstract\Collection
{
    public function add(
        Error $item
    ): self {
        return parent::addItem($item);
    }

    /**
     * @return list<string>
     */
    public function toArray(): array
    {
        return $this->map(fn (Error $error): string => $error->value);
    }

    public function __toString(): string
    {
        return implode("\n", $this->items);
    }
}
