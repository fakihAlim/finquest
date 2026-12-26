<?php

// Skrip verifikasi konkurensi paralel nyata pada MySQL 8 (TC-020).
// Menjalankan 6 proses PHP simultan yang mencoba memindahkan VRp60.000 dari dompet bersaldo VRp100.000.
// Hasil wajib: tepat 1 berhasil, 5 gagal InsufficientBalance, saldo akhir dompet VRp40.000, tabungan VRp60.000, dan finance:reconcile lulus.

use App\Domain\Allowance\Actions\GrantManualAllowanceAction;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\TransferWalletToSavingsAction;
use App\Domain\Finance\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Models\SavingsAccount;
use App\Domain\Finance\Models\Wallet;
use App\Domain\Finance\Services\ReconcileLedgerService;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use Database\Seeders\FinancialFoundationSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

// Force finquest_test DB cleanly for both coordinator and worker processes so main dev DB is never touched.
if (config('database.connections.mysql.database') !== 'finquest_test') {
    config(['database.connections.mysql.database' => 'finquest_test']);
    DB::purge('mysql');
}

$workerMode = ($argv[1] ?? null) === '--worker';

if ($workerMode) {
    $playerId = (int) $argv[2];
    $key = $argv[3];
    $player = PlayerProfile::query()->with('user')->findOrFail($playerId);

    try {
        app(TransferWalletToSavingsAction::class)->execute(
            actor: $player->user,
            player: $player,
            amount: 60000,
            clientIdempotencyKey: $key,
        );
        echo 'OK';
    } catch (InsufficientBalanceException) {
        echo 'INSUFFICIENT';
    } catch (Throwable $e) {
        echo 'ERR:'.$e->getMessage();
    }
    exit(0);
}

Artisan::call('migrate:fresh', ['--force' => true]);
Artisan::call('db:seed', ['--class' => FinancialFoundationSeeder::class, '--force' => true]);

$parent = User::factory()->create();
$family = app(CreateFamilyAction::class)->execute($parent, 'Keluarga Concurrency');
$player = app(CreateChildAccountAction::class)->execute($parent, $family, [
    'display_name' => 'Race Test',
    'login_username' => 'racetest',
    'pin' => '4829',
    'avatar_key' => 'penjelajah_1',
]);

app(GrantManualAllowanceAction::class)->execute($parent, $player, 100000, 'Modal concurrency', (string) Str::uuid());
app(ProvisionPlayerWalletAction::class)->execute($player);
app(ProvisionPlayerSavingsAction::class)->execute($player);

$workers = 6;
$processes = [];
$pipesList = [];
$script = __FILE__;

for ($i = 0; $i < $workers; $i++) {
    $cmd = [PHP_BINARY, $script, '--worker', (string) $player->id, 'race-'.Str::uuid()];
    $env = array_merge(getenv() ?: [], [
        'DB_DATABASE' => 'finquest_test',
    ]);
    $proc = proc_open($cmd, [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes, dirname(__DIR__), $env);

    fclose($pipes[0]);
    $processes[] = $proc;
    $pipesList[] = $pipes;
}

$results = [];
foreach ($processes as $idx => $proc) {
    $stdout = trim(stream_get_contents($pipesList[$idx][1]));
    $stderr = trim(stream_get_contents($pipesList[$idx][2]));
    fclose($pipesList[$idx][1]);
    fclose($pipesList[$idx][2]);
    proc_close($proc);
    $results[] = $stdout !== '' ? $stdout : "STDERR:{$stderr}";
}

$okCount = count(array_filter($results, fn ($r) => $r === 'OK'));
$insuffCount = count(array_filter($results, fn ($r) => $r === 'INSUFFICIENT'));
$walletBal = (int) Wallet::query()->where('player_id', $player->id)->value('cached_balance');
$savingsBal = (int) SavingsAccount::query()->where('player_id', $player->id)->value('cached_balance');
$reconcile = app(ReconcileLedgerService::class)->reconcile();

echo json_encode([
    'results' => $results,
    'ok_count' => $okCount,
    'insufficient_count' => $insuffCount,
    'wallet_balance' => $walletBal,
    'savings_balance' => $savingsBal,
    'reconcile_healthy' => $reconcile['is_healthy'],
], JSON_PRETTY_PRINT).PHP_EOL;

if ($okCount !== 1 || $insuffCount !== ($workers - 1) || $walletBal !== 40000 || $savingsBal !== 60000 || ! $reconcile['is_healthy']) {
    exit(1);
}
