<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProjectImage extends Model {
 protected $table = 'project_images';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['sort_order'=>'integer']; }
public function project() { return $this->belongsTo(Project::class); }
}
