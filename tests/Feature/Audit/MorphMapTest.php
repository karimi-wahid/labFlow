<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

test('every application model has a morph alias', function () {
    $models = collect(File::files(app_path('Models')))
        ->map(fn (SplFileInfo $file) => 'App\\Models\\'.$file->getBasename('.php'))
        ->filter(fn (string $class) => is_subclass_of($class, Model::class))
        ->values();

    expect($models)->not->toBeEmpty()
        ->and(array_values(array_diff($models->all(), Relation::morphMap())))->toBe([]);
});
