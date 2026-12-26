<?php

namespace App\Exceptions\Domain;

use App\Models\LabTestComponent;
use RuntimeException;

class LabTestComponentHasResultsException extends RuntimeException
{
    public static function forComponent(LabTestComponent $component): self
    {
        return new self(__(
            'The ":name" component cannot be deleted because it already has recorded results. Keep it for historical orders instead.',
            ['name' => $component->name],
        ));
    }
}
