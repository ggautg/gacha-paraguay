<?php

namespace Tests\QA;

use App\Models\Character;
use App\Models\CollectionEntry;
use App\Models\Player;
use App\Models\Pull;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Module 8: basic performance and health checks.
 *
 * These tests are not load tests. They guard against obvious N+1 patterns and
 * capture query counts / payload sizes as evidence for the QA report.
 */
class PerformanceHealthTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(int $count = 30): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $rarity = $i <= 3 ? 3 : ($i <= 10 ? 2 : 1);
            Character::query()->create([
                'slug' => "qa-perf-{$i}",
                'name' => "QA Perf {$i}",
                'wiki_title' => "QA Perf {$i}",
                'wiki_url' => "https://example.invalid/{$i}",
                'role' => 'Role',
                'era' => '2000',
                'category' => 'QA',
                'rarity' => $rarity,
                'extract' => str_repeat('Extract ', 20),
                'image_path' => "characters/qa-perf-{$i}.jpg",
            ]);
        }
    }

    private function makePlayer(): Player
    {
        return Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA perf',
            'coins' => (int) config('gachapon.economy.starting_coins'),
        ]);
    }

    /**
     * @return array{count:int,queries:list<string>}
     */
    private function captureQueries(callable $callback): array
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $callback();

        return ['count' => count($queries), 'queries' => $queries];
    }

    public function test_home_query_count_is_bounded(): void
    {
        $this->seedCatalog(30);
        $player = $this->makePlayer();
        $chars = Character::query()->limit(10)->get();
        foreach ($chars as $index => $char) {
            CollectionEntry::query()->create(['player_id' => $player->id, 'character_id' => $char->id, 'quantity' => 1]);
            Pull::query()->create([
                'player_id' => $player->id,
                'character_id' => $char->id,
                'rarity' => $char->rarity,
                'cost' => 3044000,
                'is_new' => $index < 5,
                'refund' => 0,
            ]);
        }

        $this->withoutVite();
        $captured = $this->captureQueries(function () use ($player): void {
            $this->withCookie('gacha_player', $player->token)->get('/')->assertOk();
        });

        // Bounded: shared player presenter + recent pulls + showcase + player lookup.
        // Not a strict exact count to avoid fragility, but catches N+1.
        $this->assertLessThanOrEqual(20, $captured['count'], "Home queries: {$captured['count']}");
        fwrite(STDERR, "\nHOME_QUERY_COUNT={$captured['count']}\n");
    }

    public function test_album_query_count_is_bounded(): void
    {
        $this->seedCatalog(84);
        $player = $this->makePlayer();
        $chars = Character::query()->limit(20)->get();
        foreach ($chars as $char) {
            CollectionEntry::query()->create(['player_id' => $player->id, 'character_id' => $char->id, 'quantity' => 1]);
        }

        $this->withoutVite();
        $captured = $this->captureQueries(function () use ($player): void {
            $this->withCookie('gacha_player', $player->token)->get('/coleccion')->assertOk();
        });

        $this->assertLessThanOrEqual(15, $captured['count'], "Album queries: {$captured['count']}");
        fwrite(STDERR, "\nALBUM_QUERY_COUNT={$captured['count']}\n");
    }

    public function test_pull_endpoint_query_count_is_bounded(): void
    {
        $this->seedCatalog(30);
        $player = $this->makePlayer();

        $captured = $this->captureQueries(function () use ($player): void {
            $this->withCookie('gacha_player', $player->token)
                ->post('/tirar', ['count' => 1])
                ->assertRedirect(route('home'));
        });

        $this->assertLessThanOrEqual(30, $captured['count'], "Pull queries: {$captured['count']}");
        fwrite(STDERR, "\nPULL_QUERY_COUNT={$captured['count']}\n");
    }

    public function test_multi_pull_query_count_is_bounded(): void
    {
        $this->seedCatalog(30);
        $player = $this->makePlayer();
        $player->coins = (int) config('gachapon.economy.price_multi');
        $player->save();

        $captured = $this->captureQueries(function () use ($player): void {
            $this->withCookie('gacha_player', $player->token)
                ->post('/tirar', ['count' => 10])
                ->assertRedirect(route('home'));
        });

        $this->assertLessThanOrEqual(80, $captured['count'], "Multi-pull queries: {$captured['count']}");
        fwrite(STDERR, "\nMULTI_PULL_QUERY_COUNT={$captured['count']}\n");
    }

    public function test_home_inertia_payload_size_is_reasonable(): void
    {
        $this->seedCatalog(84);
        $player = $this->makePlayer();
        $this->withoutVite();

        $response = $this->withCookie('gacha_player', $player->token)->get('/')->assertOk();
        $content = $response->getContent();
        $size = strlen((string) $content);

        fwrite(STDERR, "\nHOME_HTML_BYTES={$size}\n");
        $this->assertLessThan(500_000, $size, 'Home HTML payload unexpectedly large');
    }

    public function test_album_inertia_payload_size_is_reasonable(): void
    {
        $this->seedCatalog(84);
        $player = $this->makePlayer();
        $this->withoutVite();

        $response = $this->withCookie('gacha_player', $player->token)->get('/coleccion')->assertOk();
        $size = strlen((string) $response->getContent());

        fwrite(STDERR, "\nALBUM_HTML_BYTES={$size}\n");
        $this->assertLessThan(1_500_000, $size, 'Album HTML payload unexpectedly large');
    }
}
