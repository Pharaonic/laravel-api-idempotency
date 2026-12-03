<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\ApiIdempotency\Tests\Fixtures\SideEffects;

test('the migration and the store use the configured table and connection', function () {
    config([
        'database.connections.idempotency' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'pharaonic.api-idempotency.store.connection' => 'idempotency',
        'pharaonic.api-idempotency.store.table' => 'custom_idempotency_keys',
    ]);

    Schema::dropIfExists('idempotency_keys');
    Schema::dropIfExists('migrations');
    $this->app->make(Kernel::class)->call('migrate', self::MIGRATIONS);

    expect(Schema::connection('idempotency')->hasTable('custom_idempotency_keys'))->toBeTrue();
    expect(Schema::connection('idempotency')->hasTable('idempotency_keys'))->toBeFalse();
    expect(Schema::hasTable('idempotency_keys'))->toBeFalse();
    expect(Schema::hasTable('custom_idempotency_keys'))->toBeFalse();

    $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201);
    $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201)->assertHeader('Idempotency-Replayed', 'true');

    expect(SideEffects::$count)->toBe(1);
    expect(DB::connection('idempotency')->table('custom_idempotency_keys')->count())->toBe(1);

    $this->app->make(Kernel::class)->call('migrate:rollback', self::MIGRATIONS);
    expect(Schema::connection('idempotency')->hasTable('custom_idempotency_keys'))->toBeFalse();
});

test('the configuration survives config caching', function () {
    // config:cache writes var_export() of the whole repository and loads it back.
    $config = $this->app['config']->all();
    $file = $this->temporaryFile('php');
    file_put_contents($file, '<?php return '.var_export($config, true).';'.PHP_EOL);
    $cached = require $file;

    expect($cached['pharaonic']['api-idempotency'])->toBe($config['pharaonic']['api-idempotency']);

    $this->app['config']->set($cached);

    $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201);
    $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201)->assertHeader('Idempotency-Replayed', 'true');
    expect(SideEffects::$count)->toBe(1);
});
