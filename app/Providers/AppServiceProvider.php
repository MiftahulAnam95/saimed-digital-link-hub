<?php

namespace App\Providers;

use App\Services\MySqlConnection;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Prepared statements must keep their MySQLi connection alive for the request.
        // A scoped binding is also reset between requests in long-running workers.
        $this->app->scoped(MySqlConnection::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
