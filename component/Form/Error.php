<?php

declare(strict_types=1);

namespace Phant\Verification\Form;

use Phant\DataStructure\Abstract\Value\Varchar;

class Error extends Varchar
{
    public function __construct(string $value)
    {
        parent::__construct(trim($value));
    }
}
