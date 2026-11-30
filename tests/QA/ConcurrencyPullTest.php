<?php

namespace Tests\QA;

use App\Models\Character;
use App\Models\Player;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Module 1: two real processes pulling from the same balance at the same time.
 *
 * RefreshDatabase is intentionally not used here: its transaction would hide the
 * writes from the child processes. The test runs only on MySQL, where
 * lockForUpdate() has a real effect.
 */
class ConcurrencyPullTest extends TestCase
{
    private string $barrier;

    /** @var array<int, string> */
    private array $resultPaths = [];

    /** @var array<int, resource> */
    private array $processes = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Concurrency assertions require the MySQL QA configuration.');
        }

        Artisan::call('migrate:fresh', ['--force' => true]);

        Character::query()->create([
            'slug' => 'qa-concurrent-character',
            'name' => 'QA concurrent character',
            'wiki_title' => 'QA concurrent character',
            'wiki_url' => 'https://example.invalid/qa',
            'role' => 'QA role',
            'era' => '2000',
            'category' => 'QA',
            'rarity' => 1,
            'extract' => 'QA extract.',
        ]);

        Config::set('gachapon.rates', [1 => 100, 2 => 0, 3 => 0]);

        $unique = Str::uuid()->toString();
        $this->barrier = sys_get_temp_dir()."/qa_barrier_{$unique}";
        $this->resultPaths = [
            sys_get_temp_dir()."/qa_result_a_{$unique}.json",
            sys_get_temp_dir()."/qa_result_b_{$unique}.json",
        ];
    }

    protected function tearDown(): void
    {
        foreach ($this->processes as $process) {
            if (is_resource($process)) {
                proc_close($process);
            }
        }

        @unlink($this->barrier);
        foreach ($this->resultPaths as $path) {
            @unlink($path);
        }

        parent::tearDown();
    }

    public function test_two_simultaneous_pulls_spend_the_balance_only_once(): void
    {
        $price = (int) config('gachapon.economy.price_single');
        $player = Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA concurrent player',
            'coins' => $price,
        ]);

        $worker = realpath(__DIR__.'/ConcurrencyWorker.php');
        foreach ($this->resultPaths as $index => $path) {
            $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($worker)
                .' pull '.$player->getKey()
                .' '.escapeshellarg($path)
                .' '.escapeshellarg($this->barrier);

            $this->processes[$index] = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            fclose($pipes[1]);
            fclose($pipes[2]);
        }

        touch($this->barrier);

        $deadline = microtime(true) + 30;
        foreach ($this->resultPaths as $path) {
            while (! file_exists($path) && microtime(true) < $deadline) {
                usleep(50_000);
            }
            $this->assertFileExists($path, 'A concurrent worker did not finish in time.');
        }

        // Give both children a moment to flush their output before reading state.
        usleep(200_000);

        $outcomes = array_map(
            fn (string $path) => json_decode((string) file_get_contents($path), true),
            $this->resultPaths
        );

        $this->assertSame(1, count(array_filter($outcomes, fn (array $outcome) => $outcome['ok'] === true)));
        $this->assertSame(1, count(array_filter($outcomes, fn (array $outcome) => $outcome['ok'] === false)));

        $player->refresh();
        $this->assertSame(0, $player->coins);
        $this->assertSame(1, $player->total_pulls);
        $this->assertSame(1, $player->pulls()->count());
        $this->assertSame(1, $player->collection()->count());
    }
}
