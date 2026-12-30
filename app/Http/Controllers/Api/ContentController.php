<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
class ContentController extends Controller {
 private function definition(string $resource): array {
  $definition=config('content',[])[$resource]??null; abort_unless(is_array($definition),404); return $definition;
 }
 public function index(Request $request,string $resource) {
  $definition=$this->definition($resource);
  return $definition['model']::query()->orderByDesc('id')->paginate(20);
 }
 public function show(string $resource,int $id) {
  $definition=$this->definition($resource);
  return response()->json(['data'=>$definition['model']::findOrFail($id)]);
 }
 public function store(Request $request,string $resource) {
  $definition=$this->definition($resource);
  $data=$request->validate($this->rules($definition));
  $this->validateSetting($resource,$data);
  $record=DB::transaction(function() use($definition,$data,$resource) {
   $tags=$data['tag_ids']??[];unset($data['tag_ids']);
   if (in_array($resource,['posts','projects']) && ($data['status']??null)==='published' && empty($data['published_at'])) $data['published_at']=now();
   $record=$definition['model']::create($data);
   if ($resource==='posts') $record->tags()->sync($tags);
   return $record;
  });
  return response()->json(['data'=>$record],201);
 }
 public function update(Request $request,string $resource,int $id) {
  $definition=$this->definition($resource); $record=$definition['model']::findOrFail($id);
  $data=$request->validate($this->rules($definition,$record));
  $this->validateSetting($resource,$data);
  $this->validateHierarchy($resource,$record,$data);
  DB::transaction(function() use($record,$data,$resource) {
   $tags=$data['tag_ids']??null;unset($data['tag_ids']);
   if (in_array($resource,['posts','projects']) && ($data['status']??null)==='published' && empty($data['published_at'])) $data['published_at']=$record->published_at??now();
   $record->update($data);
   if ($resource==='posts' && $tags!==null) $record->tags()->sync($tags);
  });
  return response()->json(['data'=>$record->fresh()]);
 }
 private function validateHierarchy(string $resource,$record,array $data): void {
  if ($resource!=='categories' || empty($data['parent_id'])) return;
  $parent=(int)$data['parent_id'];$visited=[];
  while ($parent) {
   if ($parent===$record->id || isset($visited[$parent])) {
    throw \Illuminate\Validation\ValidationException::withMessages(['parent_id'=>'A category cannot create a parent cycle.']);
   }
   $visited[$parent]=true;$parent=(int)\App\Models\Category::whereKey($parent)->value('parent_id');
  }
 }
 private function validateSetting(string $resource,array $data): void {
  if ($resource!=='settings' || ($data['value']??null)===null) return;
  $rule=match($data['type']) {'json'=>'json','integer'=>'integer','boolean'=>'in:0,1,true,false',default=>'string'};
  validator(['value'=>$data['value']],['value'=>$rule])->validate();
 }
 private function rules(array $definition,$record=null): array {
  $rules=$definition['rules']; $table=(new $definition['model'])->getTable();
  foreach (['slug','key'] as $key) {
   if (isset($rules[$key])) $rules[$key]=array_merge(explode('|',$rules[$key]),[Rule::unique($table,$key)->ignore($record?->id)]);
  }
  if ($table==='tags') $rules['name']=[...explode('|',$rules['name']),Rule::unique($table,'name')->ignore($record?->id)];
  return $rules;
 }
 public function destroy(string $resource,int $id) {
  $definition=$this->definition($resource); $definition['model']::findOrFail($id)->delete(); return response()->noContent();
 }
}
