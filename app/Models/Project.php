<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Project extends Model {
 use SoftDeletes;
 protected $table = 'projects';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['is_featured'=>'boolean', 'published_at'=>'datetime', 'sort_order'=>'integer']; }
public function category() { return $this->belongsTo(ProjectCategory::class); }
 public function images() { return $this->hasMany(ProjectImage::class)->orderBy('sort_order'); }
 public function technologies() { return $this->hasMany(ProjectTechnology::class)->orderBy('sort_order'); }
}
