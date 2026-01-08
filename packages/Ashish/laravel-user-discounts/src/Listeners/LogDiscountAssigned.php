<?php

namespace Ashish\UserDiscounts\Listeners;

use Ashish\UserDiscounts\Events\DiscountAssigned;
use Ashish\UserDiscounts\Models\DiscountAudit;

class LogDiscountAssigned
{
	public function handle(DiscountAssigned $event): void
	{
		DiscountAudit::updateOrCreate([
			'discount_id'=> $event->discount->id,
			'user_id'=> $event->userId,
			'action'=> 'assigned'],
			[
			'meta'=> json_encode([
				'code'=> $event->discount->code,
			]),
		]);
	}
}
