<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Tag extends Model {
 protected $table = 'tags';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return []; }
public function posts() { return $this->belongsToMany(Post::class); }
}
