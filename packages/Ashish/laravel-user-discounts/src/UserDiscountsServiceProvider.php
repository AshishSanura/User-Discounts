<?php
namespace Ashish\UserDiscounts;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;

use Ashish\UserDiscounts\Services\DiscountManager;
use Ashish\UserDiscounts\Events\DiscountAssigned;
use Ashish\UserDiscounts\Events\DiscountRevoked;
use Ashish\UserDiscounts\Events\DiscountApplied;
use Ashish\UserDiscounts\Listeners\LogDiscountAssigned;
use Ashish\UserDiscounts\Listeners\LogDiscountRevoked;
use Ashish\UserDiscounts\Listeners\LogDiscountApplied;
class UserDiscountsServiceProvider extends ServiceProvider
{
	public function register()
	{
		if (!function_exists('config_path')) {
			function config_path($path = '') {
				return base_path($path);
			}
		}

		$this->mergeConfigFrom(
			__DIR__ . '/config/discounts.php',
			'discounts'
		);

		$this->app->singleton('discounts', function ($app) {
			return new DiscountManager($app['config']['discounts']);
		});
	}

	public function boot()
	{
		$this->publishes([
			__DIR__ . '/config/discounts.php' => config_path('discounts.php'),
		], 'config');

		$this->loadMigrationsFrom(
			__DIR__ . '/database/migrations'
		);

		Event::listen(DiscountAssigned::class, LogDiscountAssigned::class);
		Event::listen(DiscountRevoked::class, LogDiscountRevoked::class);
		Event::listen(DiscountApplied::class, LogDiscountApplied::class);
	}
}
