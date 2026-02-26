<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\View;
use Livewire\Blaze\Runtime\BlazeRuntime;
use Symfony\Component\Process\Process;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bench:composers {--iterations=200} {--warmup=30}', function () {
    $iterations = max(1, (int) $this->option('iterations'));
    $warmup = max(0, (int) $this->option('warmup'));

    $modes = ['blaze-no-composers', 'blaze-with-composers', 'blade'];
    $results = [];

    foreach ($modes as $mode) {
        $process = new Process([
            PHP_BINARY,
            'artisan',
            'bench:composers:single',
            "--mode={$mode}",
            "--iterations={$iterations}",
            "--warmup={$warmup}",
        ], base_path());

        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException("Mode {$mode} failed: {$process->getErrorOutput()}{$process->getOutput()}");
        }

        $decoded = json_decode(trim($process->getOutput()), true);

        if (! is_array($decoded)) {
            throw new RuntimeException("Mode {$mode} produced invalid JSON: {$process->getOutput()}");
        }

        $results[] = $decoded;
    }

    $this->newLine();
    $this->line("Iterations: {$iterations}, Warmup: {$warmup}, Components per render: 360");
    $this->table(['Mode', 'Total ms', 'Avg ms/render', 'Renders/sec', 'Checksum'], array_map(fn ($row) => [
        $row['mode'],
        number_format($row['total_ms'], 2),
        number_format($row['avg_ms'], 4),
        number_format($row['req_per_sec'], 2),
        $row['checksum'],
    ], $results));

    $blade = collect($results)->firstWhere('mode', 'blade');

    foreach ($results as $row) {
        if ($row['mode'] === 'blade') {
            continue;
        }

        $delta = (($row['avg_ms'] - $blade['avg_ms']) / max($blade['avg_ms'], 0.000001)) * 100;
        $this->line(sprintf('%s vs blade: %+.2f%% avg render time', $row['mode'], $delta));
    }
})->purpose('Benchmark Blade vs Blaze on a heavy view-composer workload');

Artisan::command('bench:composers:single {--mode=} {--iterations=200} {--warmup=30}', function () {
    $mode = (string) $this->option('mode');
    $iterations = max(1, (int) $this->option('iterations'));
    $warmup = max(0, (int) $this->option('warmup'));

    $matrix = [
        'blaze-no-composers' => ['blaze_enabled' => true, 'view_composers' => false],
        'blaze-with-composers' => ['blaze_enabled' => true, 'view_composers' => true],
        'blade' => ['blaze_enabled' => false, 'view_composers' => false],
    ];

    if (! isset($matrix[$mode])) {
        throw new InvalidArgumentException('Invalid mode: '.$mode);
    }

    config()->set('blaze.enabled', $matrix[$mode]['blaze_enabled']);
    config()->set('blaze.view_composers', $matrix[$mode]['view_composers']);

    Artisan::call('view:clear', ['--quiet' => true]);
    app()->forgetInstance(BlazeRuntime::class);
    app()->forgetInstance('blaze.runtime');
    View::share('__blaze', app(BlazeRuntime::class));

    $rows = range(1, 120);

    for ($i = 0; $i < $warmup; $i++) {
        View::make('bench-page', ['rows' => $rows])->render();
    }

    gc_collect_cycles();

    $checksum = 0;
    $startedAt = hrtime(true);

    for ($i = 0; $i < $iterations; $i++) {
        $html = View::make('bench-page', ['rows' => $rows])->render();
        $checksum += strlen($html);
    }

    $elapsedNs = hrtime(true) - $startedAt;
    $totalMs = $elapsedNs / 1_000_000;

    echo json_encode([
        'mode' => $mode,
        'total_ms' => round($totalMs, 2),
        'avg_ms' => round($totalMs / $iterations, 4),
        'req_per_sec' => round(($iterations * 1000) / max($totalMs, 0.0001), 2),
        'checksum' => $checksum,
    ], JSON_THROW_ON_ERROR);
})->purpose('Run one benchmark mode in an isolated process and return JSON');
