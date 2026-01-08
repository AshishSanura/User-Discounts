<?php
namespace Ashish\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Ashish\UserDiscounts\Models\Discount;

class DiscountAudit extends Model
{
	protected $table = 'discount_audits';
	protected $fillable = ['discount_id','user_id','action','meta'];
	protected $casts = ['meta'=>'array'];

	public function discount()
	{
		return $this->belongsTo(Discount::class);
	}
}
