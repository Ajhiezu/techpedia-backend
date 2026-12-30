<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContactMessageNote extends Model {
 protected $table = 'contact_message_notes';
 protected $guarded = ['id', 'created_at', 'updated_at'];
 protected function casts(): array { return []; }
public function message() { return $this->belongsTo(ContactMessage::class,'message_id'); }
 public function admin() { return $this->belongsTo(User::class,'admin_id'); }
}
