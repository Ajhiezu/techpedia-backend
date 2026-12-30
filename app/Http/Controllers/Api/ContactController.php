<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\ContactMessageNote;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class ContactController extends Controller {
 public function store(Request $request) {
  abort_unless(config('inquiries.enabled'),503,'Inquiry submission is not available yet.');
  $data=$request->validate(['name'=>'required|string|max:255','email'=>'required|email:rfc|max:255','company'=>'nullable|string|max:255','service_needed'=>['required','string','max:255',Rule::exists('services','slug')->where('status','published')],'budget'=>'nullable|string|max:100','message'=>'required|string|min:10|max:10000','consent'=>'required|accepted','website'=>'nullable|string|max:0']);
  unset($data['consent'],$data['website']);
  $message=ContactMessage::create($data);
  if (config('inquiries.notifications_enabled')) {
   // A notification failure must not claim that a persisted inquiry was lost.
   try { \App\Jobs\NotifyInquiryRecipient::dispatch($message->id)->afterCommit(); }
   catch (\Throwable $exception) { report($exception); }
  }
  return response()->json(['message'=>'Your inquiry has been saved.'],201);
 }
 public function index(Request $request) {
  $data=$request->validate(['status'=>'nullable|in:new,read,in_progress,replied,closed']);
  return ContactMessage::query()->when($data['status']??null,fn($q,$status)=>$q->where('status',$status))->latest()->paginate(20);
 }
 public function show(int $id) { return response()->json(['data'=>ContactMessage::with('notes')->findOrFail($id)]); }
 public function update(Request $request,int $id) {
  $message=ContactMessage::findOrFail($id);$message->update($request->validate(['status'=>'required|in:new,read,in_progress,replied,closed']));
  return response()->json(['data'=>$message]);
 }
 public function note(Request $request,int $id) {
  ContactMessage::findOrFail($id);$data=$request->validate(['note'=>'required|string|max:10000']);
  return response()->json(['data'=>ContactMessageNote::create($data+['message_id'=>$id,'admin_id'=>$request->user()->id])],201);
 }
 public function destroy(int $id) { ContactMessage::findOrFail($id)->delete(); return response()->noContent(); }
}
