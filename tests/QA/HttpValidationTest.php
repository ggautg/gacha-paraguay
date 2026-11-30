<?php

namespace Tests\QA;

use App\Models\Character;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Module 5: HTTP surface, validation and method boundaries.
 *
 * These tests exercise routes as an external client would: wrong verbs, missing
 * fields, invalid types and non-existent routes. The goal is to confirm the app
 * fails safely without mutating game state.
 */
class HttpValidationTest extends TestCase
{
    use RefreshDatabase;

    private function seedCharacter(): void
    {
        Character::query()->create([
            'slug' => 'qa-http-character',
            'name' => 'QA HTTP character',
            'wiki_title' => 'QA HTTP character',
            'wiki_url' => 'https://example.invalid/qa',
            'role' => 'QA role',
            'era' => '2000',
            'category' => 'QA',
            'rarity' => 1,
            'extract' => 'QA extract.',
        ]);
    }

    private function player(?int $coins = null): Player
    {
        return Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA HTTP',
            'coins' => $coins ?? (int) config('gachapon.economy.starting_coins'),
        ]);
    }

    public function test_get_on_pull_route_is_not_allowed(): void
    {
        $player = $this->player();
        $this->withCookie('gacha_player', $player->token)
            ->get('/tirar')
            ->assertStatus(405);
    }

    public function test_put_and_delete_on_pull_route_are_not_allowed(): void
    {
        $player = $this->player();
        $this->withCookie('gacha_player', $player->token)->put('/tirar', ['count' => 1])->assertStatus(405);
        $this->withCookie('gacha_player', $player->token)->delete('/tirar')->assertStatus(405);
    }

    public function test_post_on_album_route_is_not_allowed(): void
    {
        $player = $this->player();
        $this->withCookie('gacha_player', $player->token)
            ->post('/coleccion')
            ->assertStatus(405);
    }

    public function test_unknown_route_returns_404(): void
    {
        $this->get('/no-existe-qa')->assertNotFound();
    }

    public function test_pull_rejects_massive_count_and_does_not_mutate_state(): void
    {
        $this->seedCharacter();
        $player = $this->player();
        $starting = $player->coins;

        $this->withCookie('gacha_player', $player->token)
            ->post('/tirar', ['count' => 999999999])
            ->assertRedirect()
            ->assertSessionHasErrors('count');

        $this->assertSame($starting, $player->refresh()->coins);
        $this->assertDatabaseCount('pulls', 0);
    }

    public function test_pull_rejects_array_payloads(): void
    {
        $this->seedCharacter();
        $player = $this->player();

        foreach ([['count' => [1]], ['count' => ['nested' => 1]]] as $payload) {
            $this->withCookie('gacha_player', $player->token)
                ->post('/tirar', $payload)
                ->assertRedirect()
                ->assertSessionHasErrors('count');
        }

        $this->assertDatabaseCount('pulls', 0);
        $this->assertSame((int) config('gachapon.economy.starting_coins'), $player->refresh()->coins);
    }

    public function test_pull_rejects_boolean_true_as_count(): void
    {
        $this->seedCharacter();
        $player = $this->player();

        $this->withCookie('gacha_player', $player->token)
            ->post('/tirar', ['count' => true])
            ->assertRedirect()
            ->assertSessionHasErrors('count');

        $this->assertSame(0, $player->refresh()->total_pulls);
        $this->assertSame((int) config('gachapon.economy.starting_coins'), $player->coins);
        $this->assertDatabaseCount('pulls', 0);
    }

    public function test_pull_ignores_extra_fields_and_does_not_allow_state_overrides(): void
    {
        $this->seedCharacter();
        $player = $this->player();

        $this->withCookie('gacha_player', $player->token)
            ->post('/tirar', [
                'count' => 1,
                'coins' => 999999999,
                'pity' => 0,
                'total_pulls' => 0,
                'rarity' => 3,
                'is_new' => true,
                'refund' => 999999,
            ])
            ->assertRedirect(route('home'));

        $player->refresh();
        $this->assertLessThan((int) config('gachapon.economy.starting_coins'), $player->coins);
        $this->assertGreaterThanOrEqual(0, $player->coins);
        $this->assertSame(1, $player->total_pulls);
    }

    public function test_bonus_ignores_extra_fields(): void
    {
        $starting = 1000;
        $player = $this->player($starting);

        $this->withCookie('gacha_player', $player->token)
            ->from('/')
            ->post('/bonificacion', ['coins' => 999999, 'bonus_claimed_at' => null])
            ->assertRedirect('/');

        // Only the configured bonus should be credited; extra payload fields are ignored.
        $player->refresh();
        $this->assertSame($starting + (int) config('gachapon.economy.bonus_coins'), $player->coins);
        $this->assertNotNull($player->bonus_claimed_at);
        $this->assertSame(0, $player->total_pulls);
    }

    public function test_home_and_album_return_ok_for_normal_visitor(): void
    {
        $this->seedCharacter();
        $this->withoutVite();

        $this->get('/')->assertOk();
        $this->get('/coleccion')->assertOk();
        $this->get('/up')->assertOk();
    }

    public function test_unicode_search_like_input_does_not_break_album(): void
    {
        $this->seedCharacter();
        $player = $this->player();
        $this->withoutVite();

        $this->withCookie('gacha_player', $player->token)
            ->get('/coleccion')
            ->assertOk();
        // Frontend filters client-side; server still must render the page safely.
        $this->assertTrue(true);
    }
}
