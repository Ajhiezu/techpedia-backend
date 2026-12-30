<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProjectCategory extends Model {
 protected $table = 'project_categories';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['sort_order'=>'integer', 'is_active'=>'boolean']; }
public function projects() { return $this->hasMany(Project::class,'category_id'); }
}
