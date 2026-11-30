<?php

namespace Tests\QA;

use App\Models\Character;
use App\Models\CollectionEntry;
use App\Models\Player;
use App\Support\GachaPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Module 4: catalog visibility and anti-spoiler rules.
 *
 * Locked characters must expose catalog metadata but never image or extract.
 * The album must include every character, including undiscovered ones.
 */
class CatalogAntiSpoilerTest extends TestCase
{
    use RefreshDatabase;

    private function makePlayer(): Player
    {
        return Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA album',
            'coins' => (int) config('gachapon.economy.starting_coins'),
        ]);
    }

    private function character(int $rarity, string $slug = 'qa-char'): Character
    {
        return Character::query()->create([
            'slug' => $slug,
            'name' => 'QA character '.$slug,
            'wiki_title' => 'QA character '.$slug,
            'wiki_url' => 'https://example.invalid/'.$slug,
            'image_path' => 'characters/'.$slug.'.jpg',
            'extract' => 'Secret extract '.$slug,
            'role' => 'Role '.$slug,
            'era' => '2000',
            'category' => 'QA',
            'rarity' => $rarity,
        ]);
    }

    public function test_locked_character_card_hides_image_and_extract(): void
    {
        $character = $this->character(3, 'locked');

        $card = $character->toCard(null);

        $this->assertFalse($card['owned']);
        $this->assertNull($card['image']);
        $this->assertNull($card['extract']);
        $this->assertSame('QA character locked', $card['name']);
        $this->assertSame(3, $card['rarity']);
        $this->assertSame('Role locked', $card['role']);
        $this->assertSame('https://example.invalid/locked', $card['wiki_url']);
    }

    public function test_owned_character_card_reveals_image_and_extract(): void
    {
        $character = $this->character(2, 'owned');
        $player = $this->makePlayer();
        $entry = CollectionEntry::query()->create([
            'player_id' => $player->id,
            'character_id' => $character->id,
            'quantity' => 2,
        ]);

        $card = $character->toCard($entry);

        $this->assertTrue($card['owned']);
        $this->assertSame('/storage/characters/owned.jpg', $card['image']);
        $this->assertSame('Secret extract owned', $card['extract']);
        $this->assertSame(2, $card['quantity']);
    }

    public function test_album_exposes_all_characters_and_keeps_locked_ones_spoiler_safe(): void
    {
        $locked = $this->character(3, 'locked');
        $owned = $this->character(1, 'owned');
        $player = $this->makePlayer();
        CollectionEntry::query()->create([
            'player_id' => $player->id,
            'character_id' => $owned->id,
            'quantity' => 1,
        ]);
        $this->withoutVite();

        $this->withCookie('gacha_player', $player->token)
            ->get('/coleccion')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Album')
                ->has('characters', 2)
                ->where('characters.0.id', $locked->id) // rarity desc
                ->where('characters.0.owned', false)
                ->where('characters.0.image', null)
                ->where('characters.0.extract', null)
                ->where('characters.1.id', $owned->id)
                ->where('characters.1.owned', true)
                ->where('characters.1.image', '/storage/characters/owned.jpg')
                ->where('characters.1.extract', 'Secret extract owned')
            );
    }

    public function test_recent_pulls_expose_character_name_even_if_it_was_not_owned_before(): void
    {
        $character = $this->character(1, 'recent');
        $player = $this->makePlayer();
        $pull = $player->pulls()->create([
            'character_id' => $character->id,
            'rarity' => 1,
            'cost' => 3044000,
            'is_new' => true,
            'refund' => 0,
        ]);
        $this->withoutVite();

        $this->withCookie('gacha_player', $player->token)
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('recent', 1)
                ->where('recent.0.name', 'QA character recent')
                ->where('recent.0.image', '/storage/characters/recent.jpg')
            );

        $this->assertDatabaseHas('pulls', ['id' => $pull->id]);
    }

    public function test_player_stats_count_only_owned_characters_per_rarity(): void
    {
        $player = $this->makePlayer();
        $c1 = $this->character(1, 'c1');
        $this->character(1, 'c2');
        $c3 = $this->character(3, 'c3');
        CollectionEntry::query()->create(['player_id' => $player->id, 'character_id' => $c1->id, 'quantity' => 3]);
        CollectionEntry::query()->create(['player_id' => $player->id, 'character_id' => $c3->id, 'quantity' => 1]);

        $stats = GachaPresenter::player($player)['stats'];

        $this->assertSame(3, $stats['total']);
        $this->assertSame(2, $stats['owned']);
        $this->assertSame(66.7, $stats['completion']);
        $this->assertSame(['owned' => 1, 'total' => 1], $stats['by_rarity'][3]);
        $this->assertSame(['owned' => 0, 'total' => 0], $stats['by_rarity'][2]);
        $this->assertSame(['owned' => 1, 'total' => 2], $stats['by_rarity'][1]);
    }

    public function test_showcase_only_includes_characters_owned_by_the_player(): void
    {
        $player = $this->makePlayer();
        $owned = $this->character(3, 'show-owned');
        $this->character(3, 'show-locked');
        CollectionEntry::query()->create([
            'player_id' => $player->id,
            'character_id' => $owned->id,
            'quantity' => 1,
        ]);
        $this->withoutVite();

        $this->withCookie('gacha_player', $player->token)
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('showcase', 1)
                ->where('showcase.0.id', $owned->id)
                ->where('showcase.0.owned', true)
            );
    }
}
