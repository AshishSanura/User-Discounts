<?php
namespace Ashish\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Ashish\UserDiscounts\Models\Discount;

class UserDiscount extends Model
{
	protected $table = 'user_discounts';
	protected $fillable = ['discount_id','user_id','usage_count'];

	protected $casts = [
		'usage_count' => 'integer',
	];

	public function discount()
	{
		return $this->belongsTo(Discount::class);
	}
	
}
