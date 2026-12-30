<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
class PublicContentController extends Controller {
 private const FIELDS=[
  'services'=>['id','category_id','title','slug','short_description','description','thumbnail','icon_name','features','benefits','is_featured','meta_title','meta_description'],
  'projects'=>['id','category_id','title','slug','short_description','overview','challenge','solution','results','thumbnail','project_url','published_at','meta_title','meta_description'],
  'posts'=>['id','category_id','title','slug','excerpt','content','featured_image','published_at','reading_time_minutes','meta_title','meta_description'],
  'faqs'=>['id','question','answer','category_id'],
  'testimonials'=>['id','client_name','client_title','client_company','content','rating','photo'],
 ];
 private function query(string $resource) {
  abort_unless(isset(self::FIELDS[$resource]),404);
  $model=config('content.'.$resource.'.model'); $query=$model::query()->select(self::FIELDS[$resource]);
  if ($resource==='faqs') return $query->where('is_active',true)->orderBy('sort_order')->orderBy('id');
  if ($resource==='testimonials') return $query->where('is_published',true)->orderBy('sort_order')->orderBy('id');
  $query->where('status','published');
  if (in_array($resource,['posts','projects'])) $query->whereNotNull('published_at')->where('published_at','<=',now());
  return $resource==='posts'?$query->orderByDesc('published_at')->orderByDesc('id'):$query->orderBy('sort_order')->orderBy('id');
 }
 public function index(Request $request,string $resource) {
  $query=$this->query($resource);
  $filters=$request->validate(['category_id'=>'nullable|integer|min:1','page'=>'nullable|integer|min:1']);
  if (isset($filters['category_id']) && $resource!=='testimonials') $query->where('category_id',$filters['category_id']);
  $query->select(array_values(array_diff(self::FIELDS[$resource],['description','features','benefits','overview','challenge','solution','results','content'])));
  $page=$query->paginate(20);
  if (in_array($resource,['services','projects','posts'])) {
   $page->getCollection()->load('category:id,name');
   $page->getCollection()->each(function($record) {
    $record->setAttribute('category_name',$record->category?->name);
    $record->unsetRelation('category');
   });
  }
  return $page;
 }
 public function show(string $resource,string $slug) {
  abort_unless(in_array($resource,['services','projects','posts']),404);
  $record=$this->query($resource)->where('slug',$slug)->firstOrFail();
  if ($resource==='projects') $record->load(['images','technologies']);
  if ($resource==='posts') $record->load('tags:id,name,slug');
  return response()->json(['data'=>$record]);
 }
 public function settings() {
  $keys=['site_name','site_tagline','site_email','site_phone','site_address','social_links','hero_heading','hero_subheading','about_text'];
  return response()->json(['data'=>SiteSetting::whereIn('key',$keys)->pluck('value','key')]);
 }
}
