<?php

namespace Ashish\UserDiscounts\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Ashish\UserDiscounts\Models\Discount;

class DiscountApplied
{
	use Dispatchable, SerializesModels;

	public Discount $discount;
	public int $userId;
	public float $amountBefore;
	public float $amountAfter;
	public float $fixed_amount;

	public function __construct(Discount $discount, int $userId, float $amountBefore, float $amountAfter, float $fixed_amount)
	{
		$this->discount = $discount;
		$this->userId   = $userId;
		$this->amountBefore = $amountBefore;
		$this->amountAfter  = $amountAfter;
		$this->fixed_amount  = $fixed_amount;
	}
}
