<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('boots a laravel application with a database connection', function () {
    expect(DB::connection()->getDriverName())->toBe(env('DB_CONNECTION'));
});

it('can create tables and roll back transactions', function () {
    Schema::dropIfExists('probes');
    Schema::create('probes', function ($table) {
        $table->id();
        $table->string('name');
    });

    DB::transaction(fn () => DB::table('probes')->insert(['name' => 'probe']));
    expect(DB::table('probes')->count())->toBe(1);

    rescue(fn () => DB::transaction(function () {
        DB::table('probes')->insert(['name' => 'probe']);
        throw new RuntimeException('roll back');
    }), report: false);
    expect(DB::table('probes')->count())->toBe(1);
});
