<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RobinsonRyan\FourCorners\Models\DocumentType;
use RobinsonRyan\FourCorners\Support\TablePrefixer;

/*
|--------------------------------------------------------------------------
| The database generates every key
|--------------------------------------------------------------------------
|
| In uuid7 mode no model in this package mints a key in PHP. PostgreSQL's
| uuidv7() column default is the only generator, and Eloquent reads the value
| back through INSERT ... RETURNING because `$incrementing` is true.
*/

it('lets PostgreSQL generate the key and hydrates it back onto the model', function (): void {
    $documentType = DocumentType::create([
        'code' => 'passport',
        'name' => 'Passport',
        'aspect_ratio_width' => 125,
        'aspect_ratio_height' => 88,
    ]);

    expect($documentType->id)->toBeString()
        ->and(Str::isUuid($documentType->id))->toBeTrue()
        ->and($documentType->id[14])->toBe('7')
        ->and($documentType->incrementing)->toBeTrue()
        ->and($documentType->getKeyType())->toBe('string');
});

it('does not set the key before the insert', function (): void {
    $seen = null;

    DocumentType::creating(function (DocumentType $model) use (&$seen): void {
        $seen = $model->getKey();
    });

    DocumentType::create([
        'code' => 'visa',
        'name' => 'Visa',
        'aspect_ratio_width' => 125,
        'aspect_ratio_height' => 88,
    ]);

    expect($seen)->toBeNull();
});

it('carries the uuidv7 default on every package table', function (): void {
    foreach (['document_types', 'rejection_reasons', 'document_annotations'] as $name) {
        $default = DB::table('information_schema.columns')
            ->whereRaw('table_schema = current_schema()')
            ->where('table_name', TablePrefixer::prefix($name))
            ->where('column_name', 'id')
            ->value('column_default');

        expect($default)->toBe('uuidv7()');
    }
});

it('gives a pre-0.3.0 table the default through the upgrade migration', function (): void {
    $table = TablePrefixer::prefix('document_types');

    DB::statement("alter table {$table} alter column id drop default");

    $migration = require __DIR__.'/../../database/migrations/2026_09_15_000000_add_default_uuidv7_to_four_corners_ids.php';
    $migration->up();
    $migration->up(); // idempotent

    $id = DB::table($table)->insertGetId([
        'code' => 'legacy',
        'name' => 'Legacy',
        'aspect_ratio_width' => 1,
        'aspect_ratio_height' => 1,
    ], 'id');

    expect(Str::isUuid((string) $id))->toBeTrue();
});
