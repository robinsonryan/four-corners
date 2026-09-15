<?php

declare(strict_types=1);

namespace RobinsonRyan\FourCorners\Tests;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\TestCase as Orchestra;
use RobinsonRyan\FourCorners\FourCornersServiceProvider;
use Spatie\LaravelData\LaravelDataServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function getPackageProviders($app): array
    {
        return [
            LaravelDataServiceProvider::class,
            FourCornersServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        // Set app key
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        // The package schema relies on PostgreSQL's native uuidv7() as a column
        // default, so the suite runs against a real Postgres database (the DDEV
        // `db` service) rather than SQLite.
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'pgsql',
            'host' => env('FOUR_CORNERS_TEST_DB_HOST', 'db'),
            'port' => (int) env('FOUR_CORNERS_TEST_DB_PORT', 5432),
            'database' => env('FOUR_CORNERS_TEST_DB_DATABASE', 'testing'),
            'username' => env('FOUR_CORNERS_TEST_DB_USERNAME', 'db'),
            'password' => env('FOUR_CORNERS_TEST_DB_PASSWORD', 'db'),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ]);

        // Register the package migrations with the migrator so the one-time
        // RefreshDatabase migration run picks them up. Registering the path —
        // rather than calling loadMigrationsFrom() — keeps Testbench from
        // tearing the schema down and rebuilding it per test.
        $app->afterResolving('migrator', static function (Migrator $migrator): void {
            $migrator->path(__DIR__.'/../database/migrations');
        });

        // Package config
        $app['config']->set('four_corners.id_type', 'uuid7');

        // Override middleware for testing (remove auth requirement)
        $app['config']->set('four_corners.routes.middleware', ['web']);

        // Spatie Laravel Data config (v4.x)
        $app['config']->set('data', [
            'date_format' => DATE_ATOM,
            'date_timezone' => null,
            'features' => [
                'cast_and_transform_iterables' => false,
                'ignore_exception_when_trying_to_set_computed_property_value' => false,
            ],
            'transformers' => [
                DateTimeInterface::class => \Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer::class,
                \Illuminate\Contracts\Support\Arrayable::class => \Spatie\LaravelData\Transformers\ArrayableTransformer::class,
                BackedEnum::class => \Spatie\LaravelData\Transformers\EnumTransformer::class,
            ],
            'casts' => [
                DateTimeInterface::class => \Spatie\LaravelData\Casts\DateTimeInterfaceCast::class,
                BackedEnum::class => \Spatie\LaravelData\Casts\EnumCast::class,
            ],
            'rule_inferrers' => [
                \Spatie\LaravelData\RuleInferrers\SometimesRuleInferrer::class,
                \Spatie\LaravelData\RuleInferrers\NullableRuleInferrer::class,
                \Spatie\LaravelData\RuleInferrers\RequiredRuleInferrer::class,
                \Spatie\LaravelData\RuleInferrers\BuiltInTypesRuleInferrer::class,
                \Spatie\LaravelData\RuleInferrers\AttributesRuleInferrer::class,
            ],
            'normalizers' => [
                \Spatie\LaravelData\Normalizers\ModelNormalizer::class,
                \Spatie\LaravelData\Normalizers\ArrayableNormalizer::class,
                \Spatie\LaravelData\Normalizers\ObjectNormalizer::class,
                \Spatie\LaravelData\Normalizers\ArrayNormalizer::class,
                \Spatie\LaravelData\Normalizers\JsonNormalizer::class,
            ],
            'wrap' => null,
            'var_dumper_caster_mode' => 'development',
            'structure_caching' => [
                'enabled' => false,
                'directories' => [],
                'cache' => [
                    'store' => 'file',
                    'prefix' => 'laravel-data',
                    'duration' => null,
                ],
                'reflection_discovery' => [
                    'enabled' => true,
                    'base_path' => base_path(),
                    'root_namespace' => null,
                ],
            ],
            'validation_strategy' => \Spatie\LaravelData\Support\Creation\ValidationStrategy::OnlyRequests->value,
            'name_mapping_strategy' => [
                'input' => null,
                'output' => null,
            ],
            'ignore_invalid_partials' => false,
            'max_transformation_depth' => null,
            'throw_when_max_transformation_depth_reached' => true,
            'commands' => [
                'make' => [
                    'namespace' => 'Data',
                    'suffix' => 'Data',
                ],
            ],
            'livewire' => [
                'enable_synths' => false,
            ],
        ]);
    }
}
