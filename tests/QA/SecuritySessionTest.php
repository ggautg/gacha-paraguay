<?php

namespace Tests\QA;

use App\Models\Character;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Module 3: CSRF, cookie tampering and ownership boundaries.
 *
 * Identity is cookie-based (no login). These tests confirm that a player cannot
 * act as another by guessing IDs and that state-changing routes enforce CSRF.
 */
class SecuritySessionTest extends TestCase
{
    use RefreshDatabase;

    private function seedCharacter(): void
    {
        Character::query()->create([
            'slug' => 'qa-sec-character',
            'name' => 'QA sec character',
            'wiki_title' => 'QA sec character',
            'wiki_url' => 'https://example.invalid/qa',
            'role' => 'QA role',
            'era' => '2000',
            'category' => 'QA',
            'rarity' => 1,
            'extract' => 'QA extract.',
        ]);
    }

    private function player(int $coins = 0): Player
    {
        return Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA sec',
            'coins' => $coins,
        ]);
    }

    public function test_state_changing_routes_are_protected_by_csrf_middleware(): void
    {
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        $web = $kernel->getMiddlewareGroups()['web'] ?? [];

        $this->assertContains(
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
            $web
        );
    }

    public function test_player_cannot_claim_bonus_for_another_player_by_spoofing_id(): void
    {
        $victim = $this->player(0);
        $attacker = $this->player(0);

        $this->withCookie('gacha_player', $attacker->token)
            ->from('/')
            ->post('/bonificacion', ['player_id' => $victim->id, 'id' => $victim->id])
            ->assertRedirect('/');

        $this->assertSame((int) config('gachapon.economy.bonus_coins'), $attacker->refresh()->coins);
        $this->assertSame(0, $victim->refresh()->coins);
        $this->assertNull($victim->bonus_claimed_at);
    }

    public function test_player_cannot_pull_on_behalf_of_another_by_spoofing_token(): void
    {
        $this->seedCharacter();
        $victim = $this->player((int) config('gachapon.economy.starting_coins'));
        $attacker = $this->player((int) config('gachapon.economy.starting_coins'));

        $this->withCookie('gacha_player', $attacker->token)
            ->post('/tirar', ['count' => 1, 'player_id' => $victim->id, 'gacha_player' => $victim->token])
            ->assertRedirect(route('home'));

        $this->assertSame(1, $attacker->refresh()->total_pulls);
        $this->assertSame(0, $victim->refresh()->total_pulls);
        $this->assertSame((int) config('gachapon.economy.starting_coins'), $victim->coins);
    }

    public function test_forged_uuid_cookie_cannot_hijack_existing_player(): void
    {
        $this->seedCharacter();
        $victim = $this->player(12345);
        $forged = (string) Str::uuid();

        $this->withoutVite();
        $this->withCookie('gacha_player', $forged)
            ->get('/')
            ->assertInertia(fn ($page) => $page->where('player.coins', (int) config('gachapon.economy.starting_coins')));

        $this->assertSame(12345, $victim->refresh()->coins);
        $this->assertDatabaseCount('players', 2);
    }
}
