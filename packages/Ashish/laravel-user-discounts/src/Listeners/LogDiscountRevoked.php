<?php

namespace Ashish\UserDiscounts\Listeners;

use Ashish\UserDiscounts\Events\DiscountRevoked;
use Ashish\UserDiscounts\Models\DiscountAudit;

class LogDiscountRevoked
{
	public function handle(DiscountRevoked $event): void
	{
		DiscountAudit::updateOrCreate([
			'discount_id'=> $event->discount->id,
			'user_id'=> $event->userId,
			'action'=> 'revoked'],
			[
			'meta'=> json_encode([
				'code'=> $event->discount->code,
			]),
		]);
	}
}
