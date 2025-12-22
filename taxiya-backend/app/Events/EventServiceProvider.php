<?php


namespace App\Providers;

use App\Models\Ride;
use App\Observers\RideObserver;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     */
    protected $listen = [
        // Add custom event listeners here if needed
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        // Register observers
        Ride::observe(RideObserver::class);
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}