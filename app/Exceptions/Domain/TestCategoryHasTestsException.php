<?php

namespace App\Exceptions\Domain;

use App\Models\TestCategory;
use RuntimeException;

class TestCategoryHasTestsException extends RuntimeException
{
    public static function forCategory(TestCategory $category): self
    {
        return new self(__(
            'The ":name" category cannot be deleted because it still contains tests. Move or delete those tests first.',
            ['name' => $category->name],
        ));
    }
}
