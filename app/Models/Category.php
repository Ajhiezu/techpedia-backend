<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Category extends Model {
 protected $table = 'categories';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['sort_order'=>'integer', 'is_active'=>'boolean']; }
public function parent() { return $this->belongsTo(self::class,'parent_id'); }
 public function children() { return $this->hasMany(self::class,'parent_id'); }
}
