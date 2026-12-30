<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class MediaController extends Controller {
 public function index() { return Media::latest()->paginate(20); }
 public function store(Request $request) {
  $data=$request->validate(['file'=>'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000','alt_text'=>'nullable|string|max:255']);
  $file=$data['file'];$path=$file->store('media','public');
  abort_unless(is_string($path) && $path!=='',503,'Image storage is unavailable.');
  try { $media=Media::create(['file_name'=>basename($path),'original_name'=>$file->getClientOriginalName(),'mime_type'=>$file->getMimeType(),'file_size'=>$file->getSize(),'file_path'=>$path,'alt_text'=>$data['alt_text']??null,'uploaded_by'=>$request->user()->id]); }
  catch (\Throwable $e) { Storage::disk('public')->delete($path); throw $e; }
  return response()->json(['data'=>$media],201);
 }
 public function destroy(int $id) {
  $media=Media::findOrFail($id);
  $references=[\App\Models\Service::class=>'thumbnail',\App\Models\Project::class=>'thumbnail',\App\Models\Post::class=>'featured_image',\App\Models\Testimonial::class=>'photo',\App\Models\ProjectImage::class=>'file_path'];
  foreach ($references as $model=>$column) {
   $query=$model::query();
   if (in_array($model,[\App\Models\Project::class,\App\Models\Post::class])) $query->withTrashed();
   abort_if($query->where($column,$media->file_path)->exists(),409,'This image is still used by content.');
  }
  $disk=Storage::disk('public');
  if ($disk->exists($media->file_path)) abort_unless($disk->delete($media->file_path),503,'Image storage is unavailable.');
  $media->delete(); return response()->noContent();
 }
}
