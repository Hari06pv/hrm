<?php

namespace App\Providers;

use App\Models\LeaveRequest;
use App\Models\User;
use App\Policies\LeaveRequestPolicy;
use App\Policies\UserPolicy;
use App\Session\MongoSessionHandler;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;
use MongoDB\Client;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(LeaveRequest::class, LeaveRequestPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        Session::extend('mongodb', function ($app) {
            $config = $app['config']['database.connections.mongodb'];

            return new MongoSessionHandler(
                new Client($config['dsn']),
                $config['database'],
                'sessions',
                (int) $app['config']['session.lifetime'],
            );
        });
    }
}
