<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ServiceCategory extends Model {
 protected $table = 'service_categories';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['sort_order'=>'integer', 'is_active'=>'boolean']; }
public function services() { return $this->hasMany(Service::class,'category_id'); }
}
