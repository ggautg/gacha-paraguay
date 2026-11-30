<?php

namespace Tests\QA;

use App\Models\Character;
use App\Models\Player;
use App\Services\GachaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Module 1: economy rules, balance boundaries and pull accounting.
 *
 * The cases deliberately drive the service directly when the assertion is about
 * money or pity, and use HTTP only for request validation and flash behaviour.
 * Randomness is removed by overriding the configured rates so every assertion
 * is deterministic.
 */
class EconomyModuleTest extends TestCase
{
    use RefreshDatabase;

    private function seedCharacters(array $rarities): void
    {
        foreach ($rarities as $index => $rarity) {
            Character::query()->create([
                'slug' => "qa-character-{$index}-{$rarity}",
                'name' => "QA character {$index}",
                'wiki_title' => "QA character {$index}",
                'wiki_url' => 'https://example.invalid/qa',
                'role' => 'QA role',
                'era' => '2000',
                'category' => 'QA',
                'rarity' => $rarity,
                'extract' => 'QA extract.',
            ]);
        }
    }

    private function makePlayer(?int $coins = null, int $pity = 0): Player
    {
        return Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA player',
            'coins' => $coins ?? (int) config('gachapon.economy.starting_coins'),
            'pity' => $pity,
        ]);
    }

    private function forceRarity(int $rarity): void
    {
        Config::set('gachapon.rates', [
            1 => $rarity === 1 ? 100 : 0,
            2 => $rarity === 2 ? 100 : 0,
            3 => $rarity === 3 ? 100 : 0,
        ]);
    }

    public function test_http_rejects_every_count_that_is_not_one_or_multi(): void
    {
        $this->seedCharacters([1, 2, 3]);
        $player = $this->makePlayer();

        foreach ([0, -1, 2, 3, 9, 11, 'abc', 1.5, [1], null] as $invalid) {
            $this->withCookie('gacha_player', $player->token)
                ->post('/tirar', ['count' => $invalid])
                ->assertRedirect()
                ->assertSessionHasErrors('count');
        }

        $this->assertDatabaseCount('pulls', 0);
        $this->assertSame(
            (int) config('gachapon.economy.starting_coins'),
            $player->refresh()->coins
        );
    }

    public function test_http_accepts_numeric_string_count_and_flashes_the_result(): void
    {
        $this->seedCharacters([1, 2, 3]);
        $player = $this->makePlayer();
        $price = (int) config('gachapon.economy.price_single');

        $this->withCookie('gacha_player', $player->token)
            ->post('/tirar', ['count' => '1'])
            ->assertRedirect(route('home'))
            ->assertSessionHas('pull.results')
            ->assertSessionHas('pull.summary');

        $player->refresh();
        $this->assertSame((int) config('gachapon.economy.starting_coins') - $price, $player->coins);
        $this->assertSame(1, $player->total_pulls);
        $this->assertDatabaseCount('pulls', 1);
    }

    public function test_insufficient_balance_leaves_every_table_untouched(): void
    {
        $this->seedCharacters([1]);
        $price = (int) config('gachapon.economy.price_single');
        $player = $this->makePlayer(coins: $price - 1, pity: 4);

        try {
            app(GachaService::class)->pull($player, 1);
            $this->fail('A pull with insufficient funds should have been rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coins', $exception->errors());
        }

        $player->refresh();
        $this->assertSame($price - 1, $player->coins);
        $this->assertSame(4, $player->pity);
        $this->assertSame(0, $player->total_pulls);
        $this->assertDatabaseCount('pulls', 0);
        $this->assertDatabaseCount('collection_entries', 0);
    }

    public function test_multi_pull_is_refused_when_balance_is_one_guarani_short(): void
    {
        $this->seedCharacters([1, 2, 3]);
        $price = (int) config('gachapon.economy.price_multi');
        $player = $this->makePlayer(coins: $price - 1);

        try {
            app(GachaService::class)->pull($player, (int) config('gachapon.multi_pull'));
            $this->fail('A multi pull with insufficient funds should have been rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coins', $exception->errors());
        }

        $this->assertSame($price - 1, $player->refresh()->coins);
        $this->assertDatabaseCount('pulls', 0);
    }

    public function test_balance_never_becomes_negative_after_repeated_pulls(): void
    {
        $this->forceRarity(1);
        $this->seedCharacters([1]);
        $price = (int) config('gachapon.economy.price_single');
        $player = $this->makePlayer(coins: $price * 3);

        $successful = 0;
        while ($successful < 10) {
            try {
                app(GachaService::class)->pull($player, 1);
                $successful++;
            } catch (ValidationException) {
                break;
            }
        }

        $this->assertSame(3, $successful);
        $this->assertGreaterThanOrEqual(0, $player->refresh()->coins);
        $this->assertLessThan($price, $player->coins);
        $this->assertSame(3, $player->total_pulls);
    }

    public function test_common_duplicate_refunds_twenty_percent_of_single_price(): void
    {
        $this->forceRarity(1);
        $this->seedCharacters([1]);
        $price = (int) config('gachapon.economy.price_single');
        $player = $this->makePlayer();

        app(GachaService::class)->pull($player, 1);
        $result = app(GachaService::class)->pull($player, 1);

        $expected = (int) round($price * 20 / 100);
        $this->assertFalse($result['results'][0]['is_new']);
        $this->assertSame($expected, $result['results'][0]['refund']);
        $this->assertSame(20, $result['results'][0]['refund_percent']);
        $this->assertSame(2, $player->refresh()->collection()->first()->quantity);
    }

    public function test_legendary_duplicate_refunds_the_whole_single_price(): void
    {
        $this->forceRarity(3);
        $this->seedCharacters([3]);
        $price = (int) config('gachapon.economy.price_single');
        $player = $this->makePlayer(coins: $price * 2);

        app(GachaService::class)->pull($player, 1);
        $result = app(GachaService::class)->pull($player, 1);

        $this->assertSame(3, $result['results'][0]['rarity']);
        $this->assertFalse($result['results'][0]['is_new']);
        $this->assertSame($price, $result['results'][0]['refund']);
        $this->assertSame(100, $result['results'][0]['refund_percent']);
        $this->assertSame($price, $player->refresh()->coins);
    }

    public function test_guarantee_fires_on_the_twelfth_pull_and_resets_the_counter(): void
    {
        $this->forceRarity(1);
        $this->seedCharacters([1, 3]);
        $price = (int) config('gachapon.economy.price_single');
        $player = $this->makePlayer(coins: $price * 20);

        $rarities = [];
        for ($i = 0; $i < 12; $i++) {
            $result = app(GachaService::class)->pull($player, 1);
            $rarities[] = $result['results'][0]['rarity'];
        }

        $this->assertSame(array_fill(0, 11, 1), array_slice($rarities, 0, 11));
        $this->assertSame(3, $rarities[11]);
        $this->assertSame(0, $player->refresh()->pity);
    }

    public function test_multi_pull_does_not_repeat_characters_when_ten_are_available(): void
    {
        $this->forceRarity(1);
        $this->seedCharacters([1, 1, 1, 1, 1, 1, 1, 1, 1, 1]);
        $player = $this->makePlayer(coins: (int) config('gachapon.economy.price_multi'));

        $result = app(GachaService::class)->pull($player, (int) config('gachapon.multi_pull'));
        $ids = array_column($result['results'], 'id');

        $this->assertCount(10, $ids);
        $this->assertCount(10, array_unique($ids));
    }

    public function test_forced_legendary_without_legendary_catalog_rejects_without_mutating_state(): void
    {
        $this->forceRarity(3);
        $this->seedCharacters([1]);
        $price = (int) config('gachapon.economy.price_single');
        $player = $this->makePlayer(coins: $price * 2, pity: (int) config('gachapon.pity') - 1);

        try {
            app(GachaService::class)->pull($player, 1);
            $this->fail('A guaranteed legendary pull without legendary characters should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coins', $exception->errors());
        }

        $player->refresh();
        $this->assertSame($price * 2, $player->coins);
        $this->assertSame((int) config('gachapon.pity') - 1, $player->pity);
        $this->assertSame(0, $player->total_pulls);
        $this->assertDatabaseCount('pulls', 0);
        $this->assertDatabaseCount('collection_entries', 0);
    }

    public function test_summary_matches_the_persisted_state(): void
    {
        $this->forceRarity(1);
        $this->seedCharacters([1]);
        $player = $this->makePlayer(coins: (int) config('gachapon.economy.price_multi'));

        $result = app(GachaService::class)->pull($player, (int) config('gachapon.multi_pull'));
        $summary = $result['summary'];
        $player->refresh();

        $this->assertSame((int) config('gachapon.economy.price_multi'), $summary['spent']);
        $this->assertSame(1, $summary['new']);
        $this->assertSame($player->coins, $summary['coins']);
        $this->assertSame($player->pity, $summary['pity']);
        $this->assertSame((int) config('gachapon.pity'), $summary['pity_limit']);
        $this->assertSame(10, $player->total_pulls);
        $this->assertSame(10, $player->pulls()->count());
    }

    public function test_empty_catalog_blocks_the_pull_without_charging(): void
    {
        $player = $this->makePlayer();

        try {
            app(GachaService::class)->pull($player, 1);
            $this->fail('A pull with an empty catalog should have been rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coins', $exception->errors());
        }

        $this->assertSame(
            (int) config('gachapon.economy.starting_coins'),
            $player->refresh()->coins
        );
        $this->assertDatabaseCount('pulls', 0);
    }

    public function test_pull_flash_is_consumed_by_the_next_request(): void
    {
        $this->seedCharacters([1, 2, 3]);
        $player = $this->makePlayer();
        $this->withoutVite();

        $this->withCookie('gacha_player', $player->token)
            ->post('/tirar', ['count' => 1])
            ->assertRedirect(route('home'));

        $this->withCookie('gacha_player', $player->token)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('lastPull.results', 1));

        // The key always exists in props; the reveal is gone once its value is null.
        $this->withCookie('gacha_player', $player->token)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->missing('lastPull.results'));

        $this->assertSame(1, $player->refresh()->total_pulls);
    }

    public function test_replaying_the_same_post_charges_twice_by_design(): void
    {
        $this->forceRarity(1);
        $this->seedCharacters([1]);
        $player = $this->makePlayer();
        $price = (int) config('gachapon.economy.price_single');
        $refund = (int) round($price * 20 / 100);

        for ($i = 0; $i < 2; $i++) {
            $this->withCookie('gacha_player', $player->token)
                ->post('/tirar', ['count' => 1])
                ->assertRedirect(route('home'));
        }

        $this->assertSame(2, $player->refresh()->total_pulls);
        $this->assertSame((int) config('gachapon.economy.starting_coins') - 2 * $price + $refund, $player->coins);
        $this->assertDatabaseCount('pulls', 2);
    }

    public function test_service_coerces_unexpected_counts_to_a_single_pull(): void
    {
        $this->forceRarity(1);
        $this->seedCharacters([1]);
        $price = (int) config('gachapon.economy.price_single');

        foreach ([0, -5, 999] as $count) {
            $player = $this->makePlayer(coins: $price * 2);
            $result = app(GachaService::class)->pull($player, $count);

            $this->assertCount(1, $result['results']);
            $this->assertSame($price, $result['summary']['spent']);
            $this->assertSame($price, $player->refresh()->coins);
        }
    }
}
