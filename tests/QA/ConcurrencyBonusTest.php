<?php

namespace Tests\QA;

use App\Models\Player;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Module 2: two real processes claiming the bonus at the same time.
 *
 * The controller guards the bonus with lockForUpdate() + canClaimBonus() inside
 * a transaction. This test proves only one process credits the balance.
 */
class ConcurrencyBonusTest extends TestCase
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

        Carbon::setTestNow('2026-11-30 12:00:00');
        Artisan::call('migrate:fresh', ['--force' => true]);

        $unique = Str::uuid()->toString();
        $this->barrier = sys_get_temp_dir()."/qa_bonus_barrier_{$unique}";
        $this->resultPaths = [
            sys_get_temp_dir()."/qa_bonus_a_{$unique}.json",
            sys_get_temp_dir()."/qa_bonus_b_{$unique}.json",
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

        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_two_simultaneous_bonus_claims_credit_only_once(): void
    {
        $bonus = (int) config('gachapon.economy.bonus_coins');
        $player = Player::query()->create([
            'token' => (string) Str::uuid(),
            'name' => 'QA concurrent bonus',
            'coins' => 0,
        ]);

        $worker = realpath(__DIR__.'/ConcurrencyWorker.php');
        foreach ($this->resultPaths as $index => $path) {
            $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg($worker)
                .' bonus '.$player->getKey()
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
            $this->assertFileExists($path, 'A concurrent bonus worker did not finish in time.');
        }

        usleep(200_000);

        $outcomes = array_map(
            fn (string $path) => json_decode((string) file_get_contents($path), true),
            $this->resultPaths
        );

        $this->assertSame(1, count(array_filter($outcomes, fn (array $outcome) => $outcome['ok'] === true)));
        $this->assertSame(1, count(array_filter($outcomes, fn (array $outcome) => $outcome['ok'] === false)));

        $player->refresh();
        $this->assertSame($bonus, $player->coins);
        $this->assertNotNull($player->bonus_claimed_at);
    }
}
