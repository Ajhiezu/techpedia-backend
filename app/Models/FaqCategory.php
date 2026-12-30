<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FaqCategory extends Model {
 protected $table = 'faq_categories';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['sort_order'=>'integer', 'is_active'=>'boolean']; }
public function faqs() { return $this->hasMany(Faq::class,'category_id'); }
}
