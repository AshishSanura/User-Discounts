<?php

namespace Ashish\UserDiscounts\Listeners;

use Ashish\UserDiscounts\Events\DiscountApplied;
use Ashish\UserDiscounts\Models\Discount;
use Ashish\UserDiscounts\Models\DiscountAudit;
use Ashish\UserDiscounts\Models\UserDiscount;

class LogDiscountApplied
{
	public function handle(DiscountApplied $event): void
	{
		DiscountAudit::updateOrCreate([
			'discount_id'=> $event->discount->id,
			'user_id'=> $event->userId,
			'action'=> 'applied'],
			[
			'meta'=> json_encode([
				'code'=> $event->discount->code,
				'amount_before'=> $event->amountBefore,
				'amount_after'=> $event->amountAfter,
				'percentage'=> $event->discount->percentage,
				'fixed_amount'=> $event->discount->fixed_amount,
			]),
		]);
	}
}
