<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Service extends Model {
 protected $table = 'services';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['features'=>'array', 'benefits'=>'array', 'is_featured'=>'boolean', 'sort_order'=>'integer']; }
public function category() { return $this->belongsTo(ServiceCategory::class); }
}
