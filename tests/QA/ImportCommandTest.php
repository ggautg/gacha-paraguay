<?php

namespace Tests\QA;

use App\Models\Character;
use App\Models\CollectionEntry;
use App\Models\Player;
use App\Models\Pull;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Module 7: gacha:import command.
 *
 * External HTTP is faked. The command must be idempotent, respect option
 * combinations, and never destroy unrelated progress except on --fresh.
 */
class ImportCommandTest extends TestCase
{
    use RefreshDatabase;

    private function fakeWiki(array $pages, ?string $imageBody = null): void
    {
        $imageBody ??= str_repeat('A', 2000);

        Http::fake(function ($request) use ($pages, $imageBody) {
            $url = $request->url();
            if (str_contains($url, 'api.php')) {
                return Http::response([
                    'query' => [
                        'pages' => $pages,
                    ],
                ]);
            }

            return Http::response($imageBody, 200, ['Content-Type' => 'image/jpeg']);
        });
    }

    public function test_import_rejects_fresh_and_only_combination(): void
    {
        $this->artisan('gacha:import', ['--fresh' => true, '--only' => 'x'])
            ->expectsOutput('--fresh y --only no se pueden combinar.')
            ->assertExitCode(1);
    }

    public function test_import_rejects_only_with_no_matches(): void
    {
        $this->artisan('gacha:import', ['--only' => 'no-existe-este-slug'])
            ->expectsOutput('Ningún personaje coincide con --only.')
            ->assertExitCode(1);
    }

    public function test_curated_character_without_wiki_is_imported_from_config(): void
    {
        config(['gachapon.roster' => [[
            'name' => 'QA Curated',
            'wiki' => null,
            'link' => 'https://example.invalid/curated',
            'extract' => 'Curated extract',
            'role' => 'Role',
            'era' => 'Now',
            'category' => 'QA',
            'rarity' => 1,
        ]]]);

        Http::fake();

        $this->artisan('gacha:import', ['--no-images' => true])->assertExitCode(0);

        $character = Character::query()->firstOrFail();
        $this->assertSame('QA Curated', $character->name);
        $this->assertSame('https://example.invalid/curated', $character->wiki_url);
        $this->assertSame('Curated extract', $character->extract);
        $this->assertNull($character->image_path);
        Http::assertNothingSent();
    }

    public function test_import_fetches_wiki_page_and_stores_character(): void
    {
        Storage::fake('public');
        config(['gachapon.roster' => [[
            'name' => 'QA Wiki Hero',
            'wiki' => 'QA Wiki Hero',
            'role' => 'Role',
            'era' => '2000',
            'category' => 'QA',
            'rarity' => 2,
        ]]]);

        $this->fakeWiki([[
            'title' => 'QA Wiki Hero',
            'extract' => 'Short extract.',
            'thumbnail' => ['source' => 'https://upload.wikimedia.org/img.jpg'],
        ]]);

        $this->artisan('gacha:import')->assertExitCode(0);

        $character = Character::query()->firstOrFail();
        $this->assertSame('qa-wiki-hero', $character->slug);
        $this->assertSame('https://es.wikipedia.org/wiki/QA_Wiki_Hero', $character->wiki_url);
        $this->assertSame('Short extract.', $character->extract);
        $this->assertSame('characters/qa-wiki-hero.jpg', $character->image_path);
        Storage::disk('public')->assertExists('characters/qa-wiki-hero.jpg');
    }

    public function test_import_missing_only_does_not_redownload_existing_portraits(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('characters/qa-existing.jpg', 'old-image');
        Character::query()->create([
            'slug' => 'qa-existing',
            'name' => 'QA Existing',
            'wiki_title' => 'QA Existing',
            'wiki_url' => 'https://es.wikipedia.org/wiki/QA_Existing',
            'image_path' => 'characters/qa-existing.jpg',
            'extract' => 'old',
            'role' => 'Role',
            'era' => '2000',
            'category' => 'QA',
            'rarity' => 1,
        ]);

        config(['gachapon.roster' => [[
            'name' => 'QA Existing',
            'wiki' => 'QA Existing',
            'role' => 'Role updated',
            'era' => '2001',
            'category' => 'QA',
            'rarity' => 1,
        ]]]);

        $this->fakeWiki([[
            'title' => 'QA Existing',
            'extract' => 'New extract.',
            'thumbnail' => ['source' => 'https://upload.wikimedia.org/new.jpg'],
        ]]);

        $this->artisan('gacha:import', ['--missing' => true])->assertExitCode(0);

        $character = Character::query()->firstOrFail();
        $this->assertSame('Role updated', $character->role);
        $this->assertSame('characters/qa-existing.jpg', $character->image_path);
        $this->assertSame('old-image', Storage::disk('public')->get('characters/qa-existing.jpg'));
    }

    public function test_import_missing_article_is_reported_and_not_created(): void
    {
        config(['gachapon.roster' => [[
            'name' => 'Missing Person',
            'wiki' => 'Missing Person',
            'role' => 'Role',
            'era' => '2000',
            'category' => 'QA',
            'rarity' => 1,
        ]]]);

        $this->fakeWiki([[
            'title' => 'Missing Person',
            'missing' => true,
        ]]);

        $this->artisan('gacha:import', ['--no-images' => true])
            ->expectsOutputToContain('Sin artículo en Wikipedia: Missing Person')
            ->assertExitCode(0);

        $this->assertDatabaseCount('characters', 0);
    }

    public function test_fresh_import_resets_catalog_and_player_progress(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('characters/old.jpg', 'old');
        $character = Character::query()->create([
            'slug' => 'old', 'name' => 'Old', 'wiki_title' => 'Old', 'wiki_url' => 'https://example.invalid/old',
            'image_path' => 'characters/old.jpg', 'rarity' => 1,
        ]);
        $player = Player::query()->create([
            'token' => '11111111-1111-1111-1111-111111111111',
            'name' => 'P', 'coins' => 1, 'total_pulls' => 9, 'pity' => 8, 'bonus_claimed_at' => now(),
        ]);
        CollectionEntry::query()->create(['player_id' => $player->id, 'character_id' => $character->id, 'quantity' => 2]);
        Pull::query()->create(['player_id' => $player->id, 'character_id' => $character->id, 'rarity' => 1, 'cost' => 1, 'is_new' => true, 'refund' => 0]);

        config(['gachapon.roster' => [[
            'name' => 'New Hero',
            'wiki' => 'New Hero',
            'role' => 'Role',
            'era' => '2000',
            'category' => 'QA',
            'rarity' => 3,
        ]]]);

        $this->fakeWiki([['title' => 'New Hero', 'extract' => 'x', 'thumbnail' => ['source' => 'https://upload.wikimedia.org/new.jpg']]]);

        $this->artisan('gacha:import', ['--fresh' => true])
            ->expectsConfirmation('Se borrarán el catálogo, las colecciones y los saldos de todos los jugadores. ¿Continuar?', 'yes')
            ->assertExitCode(0);

        $this->assertDatabaseCount('characters', 1);
        $this->assertDatabaseCount('collection_entries', 0);
        $this->assertDatabaseCount('pulls', 0);
        $player->refresh();
        $this->assertSame((int) config('gachapon.economy.starting_coins'), $player->coins);
        $this->assertSame(0, $player->total_pulls);
        $this->assertSame(0, $player->pity);
        $this->assertNull($player->bonus_claimed_at);
        Storage::disk('public')->assertMissing('characters/old.jpg');
    }

    public function test_summarize_trims_references_and_long_text(): void
    {
        config(['gachapon.roster' => [[
            'name' => 'Long Text',
            'wiki' => 'Long Text',
            'role' => 'Role',
            'era' => '2000',
            'category' => 'QA',
            'rarity' => 1,
        ]]]);

        $long = str_repeat('A', 330).'. '.str_repeat('B', 300).'[1][2]';
        $this->fakeWiki([['title' => 'Long Text', 'extract' => $long]]);

        $this->artisan('gacha:import', ['--no-images' => true])->assertExitCode(0);

        $extract = Character::query()->firstOrFail()->extract;
        $this->assertStringNotContainsString('[1]', $extract);
        $this->assertLessThanOrEqual(562, mb_strlen($extract)); // 560 + ellipsis char
        $this->assertStringEndsWith('…', $extract);
    }
}
