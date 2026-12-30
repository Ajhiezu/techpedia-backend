<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProjectTechnology extends Model {
 protected $table = 'project_technologies';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['sort_order'=>'integer']; }
public function project() { return $this->belongsTo(Project::class); }
}
