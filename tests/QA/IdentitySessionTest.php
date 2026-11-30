<?php

namespace Tests\QA;

use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Module 3: anonymous identity, cookie persistence and PRG reveal.
 *
 * The player is not authenticated; the cookie "gacha_player" binds a browser to
 * a Player row. These tests prove isolation, recovery and the flash flow.
 */
class IdentitySessionTest extends TestCase
{
    use RefreshDatabase;

    private function seedOneCharacter(): void
    {
        \App\Models\Character::query()->create([
            'slug' => 'qa-identity-character',
            'name' => 'QA identity character',
            'wiki_title' => 'QA identity character',
            'wiki_url' => 'https://example.invalid/qa',
            'role' => 'QA role',
            'era' => '2000',
            'category' => 'QA',
            'rarity' => 1,
            'extract' => 'QA extract.',
        ]);
    }

    public function test_home_creates_a_player_and_queues_the_cookie_for_a_new_visitor(): void
    {
        $this->seedOneCharacter();
        $this->withoutVite();

        $response = $this->get('/');
        $response->assertOk();

        $this->assertDatabaseCount('players', 1);
        $player = Player::query()->firstOrFail();
        $this->assertSame((int) config('gachapon.economy.starting_coins'), $player->coins);

        $cookie = $response->headers->getCookies();
        $names = array_map(fn ($c) => $c->getName(), $cookie);
        $this->assertContains('gacha_player', $names);
    }

    public function test_same_token_reuses_the_player_and_does_not_create_duplicates(): void
    {
        $player = Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA',
            'coins' => 999,
        ]);

        $this->withoutVite();
        $this->withCookie('gacha_player', $player->token)->get('/')->assertOk();
        $this->withCookie('gacha_player', $player->token)->get('/')->assertOk();

        $this->assertDatabaseCount('players', 1);
        $this->assertSame(999, $player->refresh()->coins);
    }

    public function test_unknown_token_is_discarded_and_a_fresh_identity_is_issued(): void
    {
        $this->seedOneCharacter();
        $this->withoutVite();
        $ghost = (string) Str::uuid();

        $response = $this->withCookie('gacha_player', $ghost)->get('/');
        $response->assertOk();

        $this->assertDatabaseCount('players', 1);
        $player = Player::query()->firstOrFail();
        $this->assertNotSame($ghost, $player->token);
        $this->assertTrue(Str::isUuid($player->token));
        $this->assertSame((int) config('gachapon.economy.starting_coins'), $player->coins);
    }

    public function test_player_identity_is_isolated_between_tokens(): void
    {
        $this->seedOneCharacter();
        $playerA = Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA A',
            'coins' => 111,
        ]);
        $playerB = Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA B',
            'coins' => 222,
        ]);

        $this->withCookie('gacha_player', $playerA->token)
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('player.coins', 111));

        $this->withCookie('gacha_player', $playerB->token)
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('player.coins', 222));
    }

    public function test_post_without_cookie_creates_a_player_and_still_executes_the_pull(): void
    {
        $this->seedOneCharacter();
        $price = (int) config('gachapon.economy.price_single');

        $response = $this->post('/tirar', ['count' => 1]);
        $response->assertRedirect(route('home'));

        $this->assertDatabaseCount('players', 1);
        $player = Player::query()->firstOrFail();
        $this->assertSame((int) config('gachapon.economy.starting_coins') - $price, $player->coins);
        $this->assertSame(1, $player->total_pulls);
    }

    public function test_flash_reveal_disappears_after_a_single_follow_up_get(): void
    {
        $this->seedOneCharacter();
        $player = Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA',
            'coins' => (int) config('gachapon.economy.starting_coins'),
        ]);

        $this->withoutVite();
        $this->withCookie('gacha_player', $player->token)->post('/tirar', ['count' => 1])->assertRedirect('/');

        $this->withCookie('gacha_player', $player->token)
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page->has('lastPull.results', 1));

        $this->withCookie('gacha_player', $player->token)
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page->missing('lastPull.results'));
    }

    public function test_pull_rejects_missing_count(): void
    {
        $this->seedOneCharacter();
        $player = Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA',
            'coins' => (int) config('gachapon.economy.starting_coins'),
        ]);

        $this->withCookie('gacha_player', $player->token)
            ->post('/tirar', [])
            ->assertRedirect()
            ->assertSessionHasErrors('count');
    }
}
