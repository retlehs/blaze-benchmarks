# Blaze Composer Benchmark App

This app benchmarks Blade vs Blaze on a heavy anonymous-component workload with many `View::composer()` listeners.

## What it includes

- Fresh Laravel 12 app.
- Blaze dependency from your fork branch via VCS repository:
  - `livewire/blaze: dev-feature/view-composer-support`
  - `repositories.retlehs-blaze.url: https://github.com/retlehs/blaze.git`
- Heavy benchmark page:
  - `resources/views/bench-page.blade.php`
  - 120 rows x 3 components per row (`x-bench.card`, `x-bench.metric`, `x-bench.badge`) = 360 component renders/request
- Composer registrations in `app/Providers/AppServiceProvider.php`:
  - wildcard composer (`*`)
  - component-specific composers (`bench.card`, `bench.metric`, `bench.badge`)
- Benchmark commands in `routes/console.php`:
  - `bench:composers`
  - `bench:composers:single`

## Run benchmark

```bash
cd composer-heavy-app
php artisan bench:composers --iterations=200 --warmup=30
```

## Modes measured

- `blade`: Blaze disabled
- `blaze-no-composers`: Blaze enabled, `blaze.view_composers=false`
- `blaze-with-composers`: Blaze enabled, `blaze.view_composers=true`

Each mode runs in a separate PHP process to avoid function-cache contamination between modes.
