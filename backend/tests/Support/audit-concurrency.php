<?php

use App\Enums\AuditAction;
use App\Enums\AuditModule;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage().PHP_EOL);
    exit(1);
});

$connection = DB::connection();
$database = basename(str_replace('\\', '/', $connection->getDatabaseName()));
if (! $app->environment('testing') || ! preg_match('/^pos_audit_probe_[a-f0-9]{32}(?:\.sqlite)?$/D', $database)
    || ! in_array($connection->getDriverName(), ['sqlite', 'mysql'], true)) {
    throw new RuntimeException('This probe requires a dedicated testing database.');
}

if ($connection->getDriverName() === 'sqlite') {
    $connection->statement('PRAGMA busy_timeout = 10000');
}

$write = fn () => app(AuditLogService::class)->record(
    AuditModule::Reports, AuditAction::PrintRequested, eventKey: 'reports:print:duplicate-probe',
);

if (($argv[1] ?? null) === 'worker') {
    Auth::setUser(User::findOrFail((int) $argv[2]));
    file_put_contents($argv[3], 'ready');
    echo $write()->id.PHP_EOL;

    exit;
}

$actor = User::factory()->admin()->create();
Auth::setUser($actor);
$readyFile = tempnam(sys_get_temp_dir(), 'pos_audit_');
if ($readyFile === false) {
    throw new RuntimeException('Unable to create the audit worker readiness marker.');
}
$worker = new Process([PHP_BINARY, __FILE__, 'worker', (string) $actor->id, $readyFile]);

DB::beginTransaction();
try {
    $first = $write();
    $worker->start();
    $deadline = microtime(true) + 8;
    while (file_get_contents($readyFile) !== 'ready' && $worker->isRunning() && microtime(true) < $deadline) {
        usleep(25000);
    }
    if (file_get_contents($readyFile) !== 'ready') {
        throw new RuntimeException('Competing audit writer failed to start. '.$worker->getErrorOutput().' '.$worker->getOutput());
    }
    usleep(250000);
    if (! $worker->isRunning()) {
        throw new RuntimeException('Competing writer did not wait for the first transaction.');
    }
    DB::commit();
    $worker->wait();
    $lines = preg_split('/\R/', trim($worker->getOutput()));
    if (! $worker->isSuccessful() || end($lines) !== (string) $first->id || AuditLog::count() !== 1) {
        throw new RuntimeException('Competing writer did not resolve to the original event. '.$worker->getErrorOutput());
    }
    echo $connection->getDriverName().': concurrent audit writers returned one event ID and stored one row.'.PHP_EOL;
} finally {
    if (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    if ($worker->isRunning()) {
        $worker->stop();
    }
    unlink($readyFile);
}
