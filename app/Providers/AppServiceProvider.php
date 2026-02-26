<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use function resource_path;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ConcreteView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        app('blade.compiler')->anonymousComponentPath(resource_path('views/components'));

        View::composer('*', function (ConcreteView $view): void {
            $view->with('globalStamp', 'composer-global');
        });

        View::composer('bench.card', function (ConcreteView $view): void {
            $data = $view->getData();
            $index = (int) ($data['index'] ?? 0);

            $view->with([
                'tone' => $index % 2 === 0 ? 'even' : 'odd',
                'title' => ($data['title'] ?? 'Untitled').' via composer',
            ]);
        });

        View::composer('bench.metric', function (ConcreteView $view): void {
            $data = $view->getData();
            $score = (int) ($data['score'] ?? 0);

            $view->with([
                'label' => strtoupper((string) ($data['label'] ?? 'metric')),
                'score' => $score + 7,
            ]);
        });

        View::composer('bench.badge', function (ConcreteView $view): void {
            $data = $view->getData();
            $index = (int) ($data['index'] ?? 0);

            $view->with('label', ($data['label'] ?? 'n/a').'-'.($index % 5));
        });
    }
}
