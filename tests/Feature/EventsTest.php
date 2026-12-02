<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\ApiIdempotency\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\ApiIdempotency\Events\IdempotentRequestRejected;
use Pharaonic\Laravel\ApiIdempotency\Events\IdempotentRequestReplayed;
use Pharaonic\Laravel\ApiIdempotency\Events\IdempotentRequestReserved;
use Pharaonic\Laravel\ApiIdempotency\Events\IdempotentRequestUnresolved;
use Pharaonic\Laravel\ApiIdempotency\Http\Middleware\EnsureIdempotency;
use Pharaonic\Laravel\ApiIdempotency\Tests\Fixtures\SideEffects;
use Pharaonic\Laravel\ApiIdempotency\Tests\TestCase;
use RuntimeException;

final class EventsTest extends TestCase
{
    public function test_a_reservation_and_a_replay_dispatch_one_event_each(): void
    {
        Event::fake(self::EVENTS);

        $this->idempotent('/orders', ['quantity' => 2], 'secret-client-key');
        Event::assertDispatchedTimes(IdempotentRequestReserved::class, 1);
        Event::assertNotDispatched(IdempotentRequestReplayed::class);

        $this->idempotent('/orders', ['quantity' => 2], 'secret-client-key');
        Event::assertDispatchedTimes(IdempotentRequestReserved::class, 1);
        Event::assertDispatched(IdempotentRequestReplayed::class, static function (IdempotentRequestReplayed $event): bool {
            return preg_match('/\A[0-9a-f]{64}\z/', $event->key) === 1 && $event->request->getPathInfo() === '/orders';
        });
        Event::assertNotDispatched(IdempotentRequestRejected::class);
        Event::assertNotDispatched(IdempotentRequestUnresolved::class);
    }

    public function test_a_conflict_dispatches_a_rejection_with_its_code(): void
    {
        Event::fake(self::EVENTS);

        $this->idempotent('/orders', ['quantity' => 2]);
        $this->idempotent('/orders', ['quantity' => 3]);

        Event::assertDispatched(IdempotentRequestRejected::class, static fn (IdempotentRequestRejected $event): bool => $event->reason === 'idempotency_key_conflict');
    }

    public function test_an_unknown_outcome_dispatches_an_unresolved_event_with_its_reason(): void
    {
        Event::fake(self::EVENTS);

        $this->idempotent('/fail');
        $this->idempotent('/html', [], 'key-2');
        $this->idempotent('/fail');

        Event::assertDispatched(IdempotentRequestUnresolved::class, static fn (IdempotentRequestUnresolved $event): bool => $event->reason === 'server_error');
        Event::assertDispatched(IdempotentRequestUnresolved::class, static fn (IdempotentRequestUnresolved $event): bool => $event->reason === 'unstorable_response');
        Event::assertDispatched(IdempotentRequestRejected::class, static fn (IdempotentRequestRejected $event): bool => $event->reason === 'idempotency_outcome_unknown');
    }

    public function test_requests_refused_before_reservation_dispatch_nothing(): void
    {
        Event::fake(self::EVENTS);

        $this->idempotent('/orders', ['quantity' => 2], null);
        $this->idempotent('/anonymous', ['quantity' => 2], 'key-1', 0);
        $this->getJson('/resources', ['Authorization' => 'Bearer user-1']);

        foreach (self::EVENTS as $event) {
            Event::assertNotDispatched($event);
        }
    }

    public function test_the_events_switch_turns_every_event_off_without_changing_the_outcome(): void
    {
        config(['pharaonic.api-idempotency.events' => false]);
        Event::fake(self::EVENTS);

        $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201);
        $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201)->assertHeader('Idempotency-Replayed', 'true');
        $this->idempotent('/orders', ['quantity' => 3])->assertStatus(409);
        $this->assertSame(1, SideEffects::$count);

        $this->idempotent('/fail', [], 'key-2');
        $this->assertSame('unknown', DB::table('idempotency_keys')->where('route', '/fail')->value('state'));

        foreach (self::EVENTS as $event) {
            Event::assertNotDispatched($event);
        }
    }

    public function test_without_events_suppresses_the_package_events_only_inside_the_callback(): void
    {
        Event::fake(array_merge(self::EVENTS, ['audit.probe']));

        $result = EnsureIdempotency::withoutEvents(function (): string {
            $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201);
            $this->idempotent('/orders', ['quantity' => 2])->assertStatus(201);
            Event::dispatch('audit.probe');

            return 'done';
        });

        $this->assertSame('done', $result);
        Event::assertDispatched('audit.probe');

        foreach (self::EVENTS as $event) {
            Event::assertNotDispatched($event);
        }

        $this->idempotent('/orders', ['quantity' => 2], 'key-2');
        Event::assertDispatchedTimes(IdempotentRequestReserved::class, 1);
    }

    public function test_without_events_scopes_nest_and_restore_the_previous_state(): void
    {
        Event::fake(self::EVENTS);

        EnsureIdempotency::withoutEvents(function (): void {
            EnsureIdempotency::withoutEvents(function (): void {
                $this->idempotent('/orders', ['quantity' => 2], 'inner');
            });

            $this->idempotent('/orders', ['quantity' => 2], 'outer');
        });

        Event::assertNotDispatched(IdempotentRequestReserved::class);

        $this->idempotent('/orders', ['quantity' => 2], 'after');
        Event::assertDispatchedTimes(IdempotentRequestReserved::class, 1);
    }

    public function test_without_events_restores_the_state_when_the_callback_throws(): void
    {
        Event::fake(self::EVENTS);

        try {
            EnsureIdempotency::withoutEvents(static function (): void {
                throw new RuntimeException('Callback failed.');
            });
            $this->fail('The exception must propagate.');
        } catch (RuntimeException $e) {
            $this->assertSame('Callback failed.', $e->getMessage());
        }

        $this->idempotent('/orders', ['quantity' => 2]);
        Event::assertDispatchedTimes(IdempotentRequestReserved::class, 1);
    }
}
