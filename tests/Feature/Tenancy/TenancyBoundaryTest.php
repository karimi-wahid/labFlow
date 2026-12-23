<?php

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/**
 * Application files outside the platform-admin controllers, the only place allowed to bypass tenancy (§7.1).
 *
 * @return array<string, string> relative path => contents
 */
function filesOutsidePlatformAdmin(): array
{
    return collect(File::allFiles(app_path()))
        ->mapWithKeys(fn (SplFileInfo $file) => [str_replace('\\', '/', $file->getRelativePathname()) => $file->getContents()])
        ->reject(fn (string $contents, string $path) => str_starts_with($path, 'Http/Controllers/Admin/'))
        ->all();
}

test('only platform admin controllers remove global scopes from queries', function () {
    $offenders = collect(filesOutsidePlatformAdmin())
        ->filter(fn (string $contents) => preg_match('/withoutGlobalScopes?\s*\(/', $contents) === 1)
        ->keys()
        ->all();

    expect($offenders)->toBe([]);
});

test('only platform admin controllers query tenant tables through the query builder', function () {
    $tenantTables = collect(File::allFiles(app_path('Models')))
        ->map(fn (SplFileInfo $file) => 'App\\Models\\'.str_replace(['/', '.php'], ['\\', ''], str_replace('\\', '/', $file->getRelativePathname())))
        ->filter(fn (string $class) => class_exists($class) && in_array(BelongsToTenant::class, class_uses_recursive($class), true))
        ->map(fn (string $class) => (new $class)->getTable())
        ->values();

    expect($tenantTables)->toContain(
        'patients',
        'orders',
        'order_items',
        'samples',
        'results',
        'invoices',
        'payments',
        'tenant_sequences',
        'audit_logs',
    );

    $tablePattern = '/DB::table\(\s*[\'"]('.$tenantTables->map(fn (string $table) => preg_quote($table, '/'))->implode('|').')[\'"]/';

    $offenders = collect(filesOutsidePlatformAdmin())
        ->filter(fn (string $contents) => preg_match($tablePattern, $contents) === 1)
        ->keys()
        ->all();

    expect($offenders)->toBe([]);
});
