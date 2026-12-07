<?php

declare(strict_types=1);

it('keeps composer and manifest members in exact parity', function (): void {
    $root = dirname(__DIR__, 2);
    $composer = capell_json_file_array($root . '/composer.json');
    $manifest = capell_json_file_array($root . '/capell.json');
    $screenshotContract = capell_json_file_array($root . '/docs/screenshots.json');
    $composerRequirements = widgetShowcaseStringMap($composer, 'require');
    $composerMembers = array_keys(array_filter(
        $composerRequirements,
        static fn (string $constraint, string $package): bool => $package !== 'php',
        ARRAY_FILTER_USE_BOTH,
    ));
    sort($composerMembers);
    $manifestMembers = widgetShowcaseStringList($manifest, 'dependencies.requires');
    sort($manifestMembers);

    // Core is a platform requirement of the bundle, not one of its widgets.
    foreach (array_diff($manifestMembers, ['capell-app/core']) as $member) {
        $memberDirectory = dirname($root) . '/' . substr($member, strlen('capell-app/'));
        $memberManifest = capell_json_file_array($memberDirectory . '/capell.json');
        $assetDeclarations = array_values(array_filter(
            widgetShowcaseArrayList($memberManifest, 'contributes'),
            static fn (array $entry): bool => ($entry['type'] ?? null) === 'asset',
        ));

        expect($assetDeclarations)->toHaveCount(1)
            ->and($assetDeclarations[0]['key'] ?? null)->toBe('resource-group:' . str_replace('/', '.', $member))
            ->and(is_file($memberDirectory . '/resources/dist/widget.css'))->toBeTrue()
            ->and(is_file($memberDirectory . '/resources/dist/widget.js'))->toBeTrue();
    }
    $screenshotEntries = widgetShowcaseArrayList($screenshotContract, 'entries');
    $firstScreenshot = $screenshotEntries[0] ?? [];

    expect($composerMembers)->toBe($manifestMembers)
        ->and(widgetShowcaseString($manifest, 'kind'))->toBe('bundle')
        ->and(widgetShowcaseArray($manifest, 'providers'))->each->toBe([])
        ->and(widgetShowcaseArray($manifest, 'contributes'))->toBe([])
        ->and(widgetShowcaseArray($manifest, 'healthChecks'))->toBe([])
        ->and(widgetShowcaseArray($manifest, 'surfaces'))->toBe([])
        ->and(array_column(widgetShowcaseArrayList($manifest, 'marketplace.screenshots'), 'path'))->toBe([
            'docs/assets/marketplace/listing-widget-showcase-installed.png',
            'docs/assets/marketplace/extension-card.svg',
        ])
        ->and(file_exists($root . '/docs/assets/marketplace/listing-widget-showcase-installed.png'))->toBeTrue()
        ->and($firstScreenshot['surface'] ?? null)->toBe('marketplace')
        ->and($firstScreenshot['targetType'] ?? null)->toBe('artifact')
        ->and($firstScreenshot['required'] ?? null)->toBeFalse()
        ->and(file_exists($root . '/docs/screenshots/extension-card.svg'))->toBeTrue()
        ->and(widgetShowcaseStringList($manifest, 'marketplace.categories'))->not->toContain('frontend')
        ->and(widgetShowcaseString($manifest, 'description'))->not->toBeEmpty()
        ->and((string) file_get_contents($root . '/README.md'))->toContain('Widget Showcase');
});

/**
 * @param  array<array-key, mixed>  $payload
 * @return array<array-key, mixed>
 */
function widgetShowcaseArray(array $payload, string $key): array
{
    $value = data_get($payload, $key);

    throw_unless(is_array($value), RuntimeException::class, "Widget Showcase metadata [{$key}] must be an array.");

    return $value;
}

/**
 * @param  array<array-key, mixed>  $payload
 * @return list<array<string, mixed>>
 */
function widgetShowcaseArrayList(array $payload, string $key): array
{
    $values = widgetShowcaseArray($payload, $key);
    $validated = [];

    foreach ($values as $value) {
        throw_unless(is_array($value), RuntimeException::class, "Widget Showcase metadata [{$key}] must contain arrays.");

        $validated[] = capell_string_keyed_array($value);
    }

    return $validated;
}

/** @param array<array-key, mixed> $payload */
function widgetShowcaseString(array $payload, string $key): string
{
    $value = data_get($payload, $key);

    throw_unless(is_string($value), RuntimeException::class, "Widget Showcase metadata [{$key}] must be a string.");

    return $value;
}

/**
 * @param  array<array-key, mixed>  $payload
 * @return list<string>
 */
function widgetShowcaseStringList(array $payload, string $key): array
{
    $values = widgetShowcaseArray($payload, $key);
    $validated = [];

    foreach ($values as $value) {
        throw_unless(is_string($value), RuntimeException::class, "Widget Showcase metadata [{$key}] must contain strings.");

        $validated[] = $value;
    }

    return $validated;
}

/**
 * @param  array<array-key, mixed>  $payload
 * @return array<string, string>
 */
function widgetShowcaseStringMap(array $payload, string $key): array
{
    $values = widgetShowcaseArray($payload, $key);
    $validated = [];

    foreach ($values as $name => $value) {
        throw_unless(is_string($name) && is_string($value), RuntimeException::class, "Widget Showcase metadata [{$key}] must contain string pairs.");

        $validated[$name] = $value;
    }

    return $validated;
}
