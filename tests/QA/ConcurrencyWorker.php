<?php

use App\Models\Player;
use App\Services\GachaService;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

/*
 * Child process used by the concurrency tests. It waits on a barrier file so two
 * instances start at the same instant, then performs one impact on the database.
 */
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $action, $playerId, $resultPath, $barrierPath] = $argv;

while (! file_exists($barrierPath)) {
    usleep(10_000);
}

try {
    $player = Player::query()->findOrFail((int) $playerId);

    if ($action === 'pull') {
        $result = app(GachaService::class)->pull($player, 1);

        file_put_contents($resultPath, json_encode([
            'ok' => true,
            'coins' => $result['summary']['coins'],
        ]));

        return;
    }

    if ($action === 'bonus') {
        \Illuminate\Support\Facades\DB::transaction(function () use ($player): void {
            $locked = Player::query()->lockForUpdate()->findOrFail($player->getKey());

            if (! $locked->canClaimBonus()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'bonus' => 'La bonificación todavía no está lista.',
                ]);
            }

            $locked->increment('coins', (int) config('gachapon.economy.bonus_coins'));
            $locked->bonus_claimed_at = now();
            $locked->save();
        });

        file_put_contents($resultPath, json_encode([
            'ok' => true,
            'coins' => $player->fresh()->coins,
        ]));

        return;
    }

    throw new InvalidArgumentException("Unsupported action: {$action}");
} catch (Throwable $exception) {
    file_put_contents($resultPath, json_encode([
        'ok' => false,
        'class' => get_class($exception),
        'error' => $exception->getMessage(),
    ]));
}
