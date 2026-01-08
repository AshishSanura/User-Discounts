<?php
namespace Ashish\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Ashish\UserDiscounts\Models\UserDiscount;
use Ashish\UserDiscounts\Models\DiscountAudit;

class Discount extends Model
{
	protected $table = 'discounts';
	protected $fillable = [
		'code','title','percentage','amount_before','amount_after','fixed_amount','starts_at','ends_at','active','per_user_cap'
	];
	protected $casts = [
		'percentage'=> 'float',
		'amount_before'=> 'float',
		'amount_after'=> 'float',
		'fixed_amount'=> 'float',
		'active'=> 'boolean',
		'starts_at'=> 'datetime',
		'ends_at'=> 'datetime',
	];

	public function userDiscounts(): HasMany
	{
		return $this->hasMany(UserDiscount::class);
	}

	public function isActive(): bool
	{
		if (!$this->active) return false;
		$now = now();
		if ($this->starts_at && $now->lt($this->starts_at)) return false;
		if ($this->ends_at && $now->gt($this->ends_at)) return false;
		return true;
	}

	public function users()
	{
		return $this->belongsToMany(
			config('discounts.user_model'),
			'user_discounts'
		)->withPivot('used')->withTimestamps();
	}

	public function audits()
	{
		return $this->hasMany(DiscountAudit::class);
	}
}
