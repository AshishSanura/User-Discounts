<?php

namespace Ashish\UserDiscounts\Services;

use Illuminate\Support\Facades\DB;
use Ashish\UserDiscounts\Models\Discount;
use Ashish\UserDiscounts\Models\UserDiscount;
use Ashish\UserDiscounts\Events\DiscountAssigned;
use Ashish\UserDiscounts\Events\DiscountRevoked;
use Ashish\UserDiscounts\Events\DiscountApplied;
use Ashish\UserDiscounts\Helpers\Math;

class DiscountManager
{
	protected array $config;

	public function __construct(array $config = [])
	{
		$this->config = $config;
	}

	/**
	 * Assign discount to user
	 */
	public function assign(Discount $discount, int $userId): UserDiscount
	{
		$ud = UserDiscount::firstOrCreate(
			['discount_id' => $discount->id, 'user_id' => $userId],
			['usage_count' => 0]
		);
		event(new DiscountAssigned($discount, $userId));

		return $ud;
	}

	/**
	 * Revoke discount from user
	 */
	public function revoke(Discount $discount, int $userId): void
	{
		UserDiscount::where('discount_id', $discount->id)
			->where('user_id', $userId)
			->delete();
			
		event(new DiscountRevoked($discount, $userId));
	}

	/**
	 * Check eligibility (concurrency safe)
	 */
	public function eligibleFor(Discount $discount, int $userId): bool
	{
		if (! $discount->isActive()) {
			return false;
		}

		if ($discount->per_user_cap === null) {
			return true;
		}

		$ud = DB::table('user_discounts')
			->where('discount_id', $discount->id)
			->where('user_id', $userId)
			->lockForUpdate()
			->first();

		$used = $ud ? $ud->usage_count : 0;

		return $used < $discount->per_user_cap;
	}

	/**
	 * Apply discounts
	 */
	public function apply(float $amount, int $userId, array $discounts): array
	{
		$eligible = array_filter($discounts, function ($d) use ($userId) {
			return $d instanceof Discount && $this->eligibleFor($d, $userId);
		});

		// stacking order
		if (($this->config['stacking_order'] ?? null) === 'lowest_first') {
			usort($eligible, fn ($a, $b) => ($a->percentage <=> $b->percentage));
		} else {
			usort($eligible, fn ($a, $b) => ($b->percentage <=> $a->percentage));
		}

		$original = $amount;
		$running  = $amount;
		$applied  = [];
		$totalPercentageApplied = 0;

		foreach ($eligible as $d) {

			$before = $running;
			$discountValue = 0.0;

			// calculate discount
			if ($d->percentage) {
				$discountValue = ($running * $d->percentage) / 100;
			} elseif ($d->fixed_amount) {
				$discountValue = $d->fixed_amount;
			}

			// max percentage cap
			if (!empty($this->config['max_total_percentage']) && $d->percentage) {
				$totalPercentageApplied += $d->percentage;

				if ($totalPercentageApplied > $this->config['max_total_percentage']) {
					$excess = $totalPercentageApplied - $this->config['max_total_percentage'];
					$effective = $d->percentage - $excess;

					if ($effective <= 0) {
						continue;
					}

					$discountValue = ($running * $effective) / 100;
					$appliedPercent = $effective;
				} else {
					$appliedPercent = $d->percentage;
				}
			} else {
				$appliedPercent = $d->percentage ?? null;
			}

			// rounding
			$discountValue = Math::applyRounding(
				$discountValue,
				$this->config['round_mode'] ?? 'round',
				$this->config['round_decimals'] ?? 2
			);

			if ($discountValue <= 0) {
				continue;
			}

			$appliedSuccess = false;

			DB::transaction(function () use ($d, $userId, &$appliedSuccess) {
				$updated = DB::table('user_discounts')
					->where('discount_id', $d->id)
					->where('user_id', $userId)
					->when($d->per_user_cap, function ($q) use ($d) {
						$q->where('usage_count', '<', $d->per_user_cap);
					})
					->increment('usage_count');

				if ($updated === 0) {
					DB::table('user_discounts')->insertOrIgnore([
						'discount_id' => $d->id,
						'user_id'     => $userId,
						'usage_count' => 1,
						'created_at'  => now(),
						'updated_at'  => now(),
					]);
				}

				$appliedSuccess = true;
			});

			if (! $appliedSuccess) {
				continue;
			}

			$running = max(0, $running - $discountValue);

			event(new DiscountApplied(
				$d,
				$userId,
				$before,
				$running,
				$d->fixed_amount ?? 0.0
			));

			$applied[] = [
				'discount_id'     => $d->id,
				'code'            => $d->code,
				'amount'          => $discountValue,
				'applied_percent' => $appliedPercent,
			];
		}

		$final = Math::applyRounding(
			$running,
			$this->config['round_mode'] ?? 'round',
			$this->config['round_decimals'] ?? 2
		);

		return [
			'original' => $original,
			'final'    => $final,
			'applied'  => $applied,
		];
	}
}
