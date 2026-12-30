<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Post extends Model {
 use SoftDeletes;
 protected $table = 'posts';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return ['published_at'=>'datetime', 'reading_time_minutes'=>'integer', 'is_featured'=>'boolean']; }
public function author() { return $this->belongsTo(User::class,'author_id'); }
 public function category() { return $this->belongsTo(Category::class); }
 public function tags() { return $this->belongsToMany(Tag::class); }
}
