<?php

namespace Tests\QA;

use App\Models\Character;
use App\Models\Player;
use App\Support\Salary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Module 2: bonus claim, cooldown boundaries and idempotency.
 *
 * The bonus is a money mutation, so the tests pin the clock with Carbon and
 * assert both the persisted balance and the rejection path.
 */
class BonusModuleTest extends TestCase
{
    use RefreshDatabase;

    private function seedCharacters(): void
    {
        foreach ([1, 2, 3] as $rarity) {
            Character::query()->create([
                'slug' => "qa-bonus-{$rarity}",
                'name' => "QA bonus {$rarity}",
                'wiki_title' => "QA bonus {$rarity}",
                'wiki_url' => 'https://example.invalid/qa',
                'role' => 'QA role',
                'era' => '2000',
                'category' => 'QA',
                'rarity' => $rarity,
                'extract' => 'QA extract.',
            ]);
        }
    }

    private function makePlayer(?int $coins = null, ?Carbon $claimedAt = null): Player
    {
        return Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA bonus player',
            'coins' => $coins ?? (int) config('gachapon.economy.starting_coins'),
            'bonus_claimed_at' => $claimedAt,
        ]);
    }

    public function test_bonus_is_available_for_a_new_player(): void
    {
        $player = $this->makePlayer();

        $this->assertTrue($player->canClaimBonus());
        $this->assertLessThanOrEqual(now()->addSecond()->timestamp, $player->bonusReadyAt()->timestamp);
    }

    public function test_claiming_bonus_adds_coins_persists_timestamp_and_flashes_message(): void
    {
        $this->seedCharacters();
        Carbon::setTestNow('2026-11-30 12:00:00');
        $player = $this->makePlayer(coins: 0);
        $bonus = (int) config('gachapon.economy.bonus_coins');

        $this->withCookie('gacha_player', $player->token)
            ->from('/')
            ->post('/bonificacion')
            ->assertRedirect('/')
            ->assertSessionHas('message', '¡Recibiste '.Salary::format($bonus).' ('.Salary::guaranies($bonus).')!');

        $player->refresh();
        $this->assertSame($bonus, $player->coins);
        $this->assertNotNull($player->bonus_claimed_at);
        $this->assertSame('2026-11-30 12:00:00', $player->bonus_claimed_at->format('Y-m-d H:i:s'));
    }

    public function test_second_claim_during_cooldown_is_rejected_and_balance_does_not_change(): void
    {
        $this->seedCharacters();
        Carbon::setTestNow('2026-11-30 12:00:00');
        $player = $this->makePlayer();
        $bonus = (int) config('gachapon.economy.bonus_coins');
        $starting = $player->coins;

        $this->withCookie('gacha_player', $player->token)->from('/')->post('/bonificacion')->assertRedirect('/');
        $this->withCookie('gacha_player', $player->token)
            ->from('/')
            ->post('/bonificacion')
            ->assertRedirect('/')
            ->assertSessionHasErrors('bonus');

        $this->assertSame($starting + $bonus, $player->refresh()->coins);
    }

    public function test_claim_one_second_before_cooldown_is_rejected(): void
    {
        $hours = (int) config('gachapon.economy.bonus_cooldown_hours');
        Carbon::setTestNow('2026-11-30 12:00:00');
        $player = $this->makePlayer(claimedAt: now());
        $starting = $player->coins;

        Carbon::setTestNow(now()->addHours($hours)->subSecond());

        $this->withCookie('gacha_player', $player->token)
            ->from('/')
            ->post('/bonificacion')
            ->assertRedirect('/')
            ->assertSessionHasErrors('bonus');

        $this->assertSame($starting, $player->refresh()->coins);
    }

    public function test_claim_at_exact_cooldown_boundary_is_accepted(): void
    {
        $hours = (int) config('gachapon.economy.bonus_cooldown_hours');
        $bonus = (int) config('gachapon.economy.bonus_coins');
        Carbon::setTestNow('2026-11-30 12:00:00');
        $player = $this->makePlayer(coins: 0, claimedAt: now());

        Carbon::setTestNow(now()->addHours($hours));

        $this->withCookie('gacha_player', $player->token)
            ->from('/')
            ->post('/bonificacion')
            ->assertRedirect('/')
            ->assertSessionHasNoErrors();

        $this->assertSame($bonus, $player->refresh()->coins);
    }

    public function test_bonus_can_be_claimed_again_after_cooldown(): void
    {
        $hours = (int) config('gachapon.economy.bonus_cooldown_hours');
        $bonus = (int) config('gachapon.economy.bonus_coins');
        Carbon::setTestNow('2026-11-30 12:00:00');
        $player = $this->makePlayer(coins: 0);

        $this->withCookie('gacha_player', $player->token)->from('/')->post('/bonificacion');
        Carbon::setTestNow(now()->addHours($hours)->addMinute());
        $this->withCookie('gacha_player', $player->token)->from('/')->post('/bonificacion')->assertSessionHasNoErrors();

        $this->assertSame($bonus * 2, $player->refresh()->coins);
    }

    public function test_bonus_route_rejects_get_requests(): void
    {
        $player = $this->makePlayer();

        $this->withCookie('gacha_player', $player->token)
            ->get('/bonificacion')
            ->assertStatus(405);

        $this->assertNull($player->refresh()->bonus_claimed_at);
    }

    public function test_bonus_does_not_change_pulls_or_pity(): void
    {
        Carbon::setTestNow('2026-11-30 12:00:00');
        $player = $this->makePlayer(coins: 100, claimedAt: null);
        $player->forceFill(['total_pulls' => 7, 'pity' => 4])->save();

        $this->withCookie('gacha_player', $player->token)->from('/')->post('/bonificacion')->assertRedirect('/');

        $player->refresh();
        $this->assertSame(7, $player->total_pulls);
        $this->assertSame(4, $player->pity);
        $this->assertDatabaseCount('pulls', 0);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
