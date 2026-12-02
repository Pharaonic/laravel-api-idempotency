<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiIdempotency\Tests\Feature;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\ApiIdempotency\Tests\Fixtures\SideEffects;
use Pharaonic\Laravel\ApiIdempotency\Tests\TestCase;

final class ConfigurationTest extends TestCase
{
    public function test_the_migration_and_the_store_use_the_configured_table_and_connection(): void
    {
        config([
            'database.connections.idempotency' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'pharaonic.api-idempotency.store.connection' => 'idempotency',
            'pharaonic.api-idempotency.store.table' => 'custom_idempotency_keys',
        ]);

        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('migrations');
        $this->app->make(Kernel::class)->call('migrate', self::MIGRATIONS);

        $this->assertTrue(Schema::connection('idempotency')->hasTable('custom_idempotency_keys'));
        $this->assertFalse(Schema::connection('idempotency')->hasTable('idempotency_keys'));
        $this->assertFalse(Schema::hasTable('idempotency_keys'));
        $this->assertFalse(Schema::hasTable('custom_idempotency_keys'));

        $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201);
        $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201)->assertHeader('Idempotency-Replayed', 'true');

        $this->assertSame(1, SideEffects::$count);
        $this->assertSame(1, DB::connection('idempotency')->table('custom_idempotency_keys')->count());

        $this->app->make(Kernel::class)->call('migrate:rollback', self::MIGRATIONS);
        $this->assertFalse(Schema::connection('idempotency')->hasTable('custom_idempotency_keys'));
    }

    public function test_the_configuration_survives_config_caching(): void
    {
        // config:cache writes var_export() of the whole repository and loads it back.
        $config = $this->app['config']->all();
        $file = $this->temporaryFile('php');
        file_put_contents($file, '<?php return '.var_export($config, true).';'.PHP_EOL);
        $cached = require $file;

        $this->assertSame($config['pharaonic']['api-idempotency'], $cached['pharaonic']['api-idempotency']);

        $this->app['config']->set($cached);

        $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201);
        $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201)->assertHeader('Idempotency-Replayed', 'true');
        $this->assertSame(1, SideEffects::$count);
    }
}
