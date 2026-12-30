<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContactMessage extends Model {
 protected $table = 'contact_messages';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return []; }
public function notes() { return $this->hasMany(ContactMessageNote::class,'message_id'); }
}
