<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Ashish\UserDiscounts\Models\Discount;
use Ashish\UserDiscounts\Events\DiscountAssigned;
use Ashish\UserDiscounts\Events\DiscountRevoked;
use Ashish\UserDiscounts\Events\DiscountApplied;

class DiscountTestController extends Controller
{
	public function testEvents()
	{

		$discount = Discount::first();
		if (!$discount) {
			return "Discount record not found!";
		}
		$userId = 152;

		// Events DiscountAssigned
		event(new DiscountAssigned($discount, $userId));

		// Events DiscountRevoked
		event(new DiscountRevoked($discount, $userId));
		$amountBefore = 100.00;
		$amountAfter  = 50.00;
		$fixed_amount  = 50.00;

		// Events DiscountApplied
		event(new DiscountApplied($discount,$userId,$amountBefore,$amountAfter, $fixed_amount));

		return "DiscountAssigned, DiscountRevoked, DiscountApplied Events run successfully.";
	}
}
