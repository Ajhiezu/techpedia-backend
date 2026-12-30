<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Faq extends Model {
 protected $table = 'faqs';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['sort_order'=>'integer', 'is_active'=>'boolean']; }
public function category() { return $this->belongsTo(FaqCategory::class); }
}
