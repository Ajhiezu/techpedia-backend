<?php
namespace Tests\Feature;
use App\Models\{User,Service,ServiceCategory,Project,ProjectImage,Post,Tag,Category,ContactMessage,ContactMessageNote,Media};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Storage,Hash};
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
class Phase5QualityTest extends TestCase {
 use RefreshDatabase;
 private function admin(): User {$u=User::factory()->create();$u->is_admin=true;$u->save();$this->actingAs($u);return $u;}
 private function payload(string $resource): array {
  $data=['title'=>'QA title','slug'=>'qa-slug','status'=>'draft'];
  return match($resource){
   'services','projects'=>$data,
   'posts'=>$data+['author_id'=>User::factory()->create()->id,'content'=>'QA content'],
   'faqs'=>['question'=>'QA question?','answer'=>'QA answer'],
   'testimonials'=>['client_name'=>'QA person','content'=>'QA text'],
   'service-categories','project-categories','faq-categories','tags'=>['name'=>'QA name','slug'=>'qa-slug'],
   'categories'=>['name'=>'QA category','slug'=>'qa-slug','type'=>'blog'],
   'settings'=>['key'=>'qa_setting','value'=>'QA value','type'=>'text'],
   'project-images'=>['project_id'=>Project::create($data)->id,'file_path'=>'media/qa.png'],
   'project-technologies'=>['project_id'=>Project::create($data)->id,'name'=>'QA technology'],
  };
 }
 public static function resources(): array {return array_map(fn($r)=>[$r],['services','projects','posts','faqs','testimonials','service-categories','project-categories','faq-categories','categories','tags','settings','project-images','project-technologies']);}
 #[DataProvider('resources')]
 public function test_resource_crud(string $resource): void {
  $this->admin();$payload=$this->payload($resource);$base='/api/v1/admin/content/'.$resource;
  $id=$this->postJson($base,$payload)->assertCreated()->json('data.id');
  $this->getJson($base)->assertOk()->assertJsonCount(1,'data');
  $this->getJson($base.'/'.$id)->assertOk()->assertJsonPath('data.id',$id);
  $this->putJson($base.'/'.$id,$payload)->assertOk();
  $this->deleteJson($base.'/'.$id)->assertNoContent();$this->getJson($base.'/'.$id)->assertNotFound();
 }
 #[DataProvider('resources')]
 public function test_empty_resource_payload_rejected(string $resource): void {$this->admin();$this->postJson('/api/v1/admin/content/'.$resource,[])->assertUnprocessable();}
 #[DataProvider('resources')]
 public function test_resource_mutation_denies_anonymous(string $resource): void {$this->postJson('/api/v1/admin/content/'.$resource,[])->assertUnauthorized();}
 #[DataProvider('resources')]
 public function test_resource_mutation_denies_non_admin(string $resource): void {$this->actingAs(User::factory()->create())->postJson('/api/v1/admin/content/'.$resource,[])->assertForbidden();}
 private function inquiry(): array {Service::create(['title'=>'Web','slug'=>'website','status'=>'published']);return ['name'=>'QA Person','email'=>'qa@example.test','service_needed'=>'website','message'=>'A valid QA project message.','consent'=>true];}
 public static function invalidInquiries(): array {return [['name',''],['email',''],['email','bad-address'],['message',''],['message',str_repeat('x',10001)],['name',str_repeat('x',256)],['consent',false],['service_needed','unpublished'],['website','filled']];}
 #[DataProvider('invalidInquiries')]
 public function test_invalid_inquiry_not_stored(string $field,mixed $value): void {config(['inquiries.enabled'=>true]);$data=$this->inquiry();$data[$field]=$value;$this->postJson('/api/v1/contact',$data)->assertUnprocessable();$this->assertDatabaseCount('contact_messages',0);}
 public function test_special_characters_are_stored_as_data_not_sql(): void {config(['inquiries.enabled'=>true]);$data=$this->inquiry();$data['message']="<script>alert(1)</script> ' OR 1=1; DROP TABLE users; --";$this->postJson('/api/v1/contact',$data)->assertCreated();$this->assertDatabaseHas('contact_messages',['message'=>$data['message']]);$this->assertDatabaseCount('users',0);}
 public function test_contact_rate_limit(): void {config(['inquiries.enabled'=>true]);for($i=0;$i<5;$i++)$this->postJson('/api/v1/contact',[])->assertUnprocessable();$this->postJson('/api/v1/contact',[])->assertStatus(429);}
 public function test_login_rate_limit(): void {for($i=0;$i<5;$i++)$this->postJson('/api/v1/admin/login',[])->assertUnprocessable();$this->postJson('/api/v1/admin/login',[])->assertStatus(429);}
 public function test_unregistered_email_returns_generic_error(): void {User::factory()->create(['email'=>'qa@example.test']);$this->postJson('/api/v1/admin/login',['email'=>'missing@example.test','password'=>'bad'])->assertUnprocessable()->assertJsonPath('errors.email.0','Invalid credentials.');}
 public function test_logout_invalidates_authentication(): void {$this->admin();$this->postJson('/api/v1/admin/logout')->assertNoContent();$this->assertGuest();}
 public function test_password_is_hashed(): void {$u=User::factory()->create(['password'=>'QA-secret-password']);$this->assertNotEquals('QA-secret-password',$u->password);$this->assertTrue(Hash::check('QA-secret-password',$u->password));}
 public function test_private_user_fields_not_exposed(): void {$this->admin();$this->getJson('/api/v1/admin/me')->assertOk()->assertJsonMissingPath('data.password')->assertJsonMissingPath('data.remember_token');}
 public function test_draft_project_is_hidden(): void {$p=Project::create(['title'=>'Draft','slug'=>'draft','status'=>'draft']);$this->getJson('/api/v1/projects/draft')->assertNotFound();}
 public function test_soft_deleted_post_remains_hidden(): void {$p=Post::create(['title'=>'QA','slug'=>'qa','content'=>'QA','author_id'=>User::factory()->create()->id,'status'=>'published','published_at'=>now()]);$p->delete();$this->getJson('/api/v1/posts/qa')->assertNotFound();$this->assertSoftDeleted('posts',['id'=>$p->id]);}
 public function test_pagination_filter_sort_and_eager_loading(): void {$category=ServiceCategory::create(['name'=>'Category','slug'=>'category']);for($i=0;$i<25;$i++)Service::create(['title'=>'QA '.$i,'slug'=>'qa-'.$i,'status'=>'published','category_id'=>$category->id,'sort_order'=>$i]);DB::enableQueryLog();$this->getJson('/api/v1/services?category_id='.$category->id.'&page=2')->assertOk()->assertJsonCount(5,'data')->assertJsonPath('total',25)->assertJsonPath('data.0.slug','qa-20');$this->assertLessThanOrEqual(4,count(DB::getQueryLog()));DB::disableQueryLog();}
 public function test_invalid_pagination_rejected(): void {$this->getJson('/api/v1/services?page=-1')->assertUnprocessable();}
 public function test_parent_delete_nulls_child_fk(): void {$c=ServiceCategory::create(['name'=>'QA','slug'=>'qa']);$s=Service::create(['title'=>'QA','slug'=>'qa','category_id'=>$c->id]);$c->delete();$this->assertNull($s->fresh()->category_id);}
 public function test_message_delete_cascades_private_notes(): void {$u=$this->admin();$m=ContactMessage::create(['name'=>'QA','email'=>'qa@example.test','message'=>'Private']);ContactMessageNote::create(['message_id'=>$m->id,'admin_id'=>$u->id,'note'=>'Private note']);$this->deleteJson('/api/v1/admin/messages/'.$m->id)->assertNoContent();$this->assertDatabaseCount('contact_message_notes',0);}
 public function test_transaction_rollback_restores_data(): void {try{DB::transaction(function(){Service::create(['title'=>'QA','slug'=>'qa']);throw new \RuntimeException('QA rollback');});}catch(\RuntimeException $e){}$this->assertDatabaseCount('services',0);}
 public function test_unique_slug_enforced_by_database(): void {Service::create(['title'=>'QA','slug'=>'qa']);$this->expectException(\Illuminate\Database\QueryException::class);Service::create(['title'=>'Duplicate','slug'=>'qa']);}
 public function test_invalid_fk_is_rejected(): void {$this->admin();$this->postJson('/api/v1/admin/content/services',['title'=>'QA','slug'=>'qa','status'=>'draft','category_id'=>99999])->assertUnprocessable();}
 public function test_mass_assignment_does_not_allow_privilege_escalation(): void {$u=$this->admin();$this->postJson('/api/v1/admin/content/services',['title'=>'QA','slug'=>'qa','status'=>'draft','is_admin'=>true,'id'=>99])->assertCreated()->assertJsonPath('data.id',1)->assertJsonMissingPath('data.is_admin');}
 public function test_post_tags_sync(): void {$this->admin();$tag=Tag::create(['name'=>'QA','slug'=>'qa']);$data=$this->payload('posts')+['tag_ids'=>[$tag->id]];$id=$this->postJson('/api/v1/admin/content/posts',$data)->assertCreated()->json('data.id');$this->assertDatabaseHas('post_tag',['post_id'=>$id,'tag_id'=>$tag->id]);}
 public function test_messages_workflow_and_filter(): void {$u=$this->admin();$m=ContactMessage::create(['name'=>'QA','email'=>'qa@example.test','message'=>'Private']);$this->patchJson('/api/v1/admin/messages/'.$m->id,['status'=>'read'])->assertOk();$this->postJson('/api/v1/admin/messages/'.$m->id.'/notes',['note'=>'Internal only'])->assertCreated();$this->getJson('/api/v1/admin/messages?status=new')->assertOk()->assertJsonCount(0,'data');$this->getJson('/api/v1/admin/messages/'.$m->id)->assertOk()->assertJsonCount(1,'data.notes');}
 public function test_oversized_media_rejected(): void {$this->admin();$this->post('/api/v1/admin/media',['file'=>UploadedFile::fake()->create('large.png',6000,'image/png')],['Accept'=>'application/json'])->assertUnprocessable();}
 public function test_referenced_media_cannot_be_deleted(): void {$this->admin();Storage::fake('public');Storage::disk('public')->put('media/used.png','QA');$m=Media::create(['file_name'=>'used.png','original_name'=>'used.png','mime_type'=>'image/png','file_size'=>2,'file_path'=>'media/used.png']);Service::create(['title'=>'QA','slug'=>'qa','thumbnail'=>'media/used.png']);$this->deleteJson('/api/v1/admin/media/'.$m->id)->assertStatus(409);Storage::disk('public')->assertExists('media/used.png');}
 public function test_published_date_cannot_be_accidentally_cleared(): void {$this->admin();$p=Project::create(['title'=>'QA','slug'=>'qa','status'=>'published','published_at'=>now()]);$this->putJson('/api/v1/admin/content/projects/'.$p->id,['title'=>'QA','slug'=>'qa','status'=>'published','published_at'=>null])->assertOk();$this->getJson('/api/v1/projects/qa')->assertOk();}
 public function test_category_cannot_be_its_own_parent(): void {$this->admin();$c=Category::create(['name'=>'QA','slug'=>'qa','type'=>'blog']);$this->putJson('/api/v1/admin/content/categories/'.$c->id,['name'=>'QA','slug'=>'qa','type'=>'blog','parent_id'=>$c->id])->assertUnprocessable();}
 public function test_public_responses_have_security_headers(): void {$this->getJson('/api/v1/settings')->assertHeader('X-Content-Type-Options','nosniff')->assertHeader('Referrer-Policy','strict-origin-when-cross-origin');}
 public function test_sensitive_files_are_not_public(): void {$this->get('/.env')->assertNotFound();$this->get('/composer.json')->assertNotFound();$this->get('/assets/../.env')->assertNotFound();}

 public function test_post_list_omits_heavy_body_but_detail_keeps_it(): void {$post=Post::create(['title'=>'QA','slug'=>'qa','content'=>str_repeat('Body ',2000),'author_id'=>User::factory()->create()->id,'status'=>'published','published_at'=>now()]);$list=$this->getJson('/api/v1/posts')->assertOk()->assertJsonMissingPath('data.0.content');$this->assertLessThan(3000,strlen($list->getContent()));$this->getJson('/api/v1/posts/qa')->assertOk()->assertJsonPath('data.content',$post->content);}
 public function test_category_ancestor_cycle_is_rejected(): void {$this->admin();$a=Category::create(['name'=>'A','slug'=>'a','type'=>'blog']);$b=Category::create(['name'=>'B','slug'=>'b','type'=>'blog','parent_id'=>$a->id]);$this->putJson('/api/v1/admin/content/categories/'.$a->id,['name'=>'A','slug'=>'a','type'=>'blog','parent_id'=>$b->id])->assertUnprocessable();}
 public function test_cors_does_not_allow_arbitrary_origins(): void {$response=$this->withHeader('Origin','https://untrusted.invalid')->getJson('/api/v1/settings');$this->assertNotEquals('*',$response->headers->get('Access-Control-Allow-Origin'));}

 #[DataProvider('resources')]
 public function test_invalid_type_rejected_by_every_resource(string $resource): void {$this->admin();$data=$this->payload($resource);$key=array_key_first($data);$data[$key]=['unexpected'=>'array'];$this->postJson('/api/v1/admin/content/'.$resource,$data)->assertUnprocessable();}
 public static function uniqueResources(): array {return array_map(fn($r)=>[$r],['services','projects','posts','service-categories','project-categories','faq-categories','categories','tags','settings']);}
 #[DataProvider('uniqueResources')]
 public function test_duplicates_rejected_for_unique_resources(string $resource): void {$this->admin();$data=$this->payload($resource);$url='/api/v1/admin/content/'.$resource;$this->postJson($url,$data)->assertCreated();$this->postJson($url,$data)->assertUnprocessable();}
 #[DataProvider('resources')]
 public function test_anonymous_cannot_read_update_or_delete_resource(string $resource): void {$base='/api/v1/admin/content/'.$resource;$this->getJson($base)->assertUnauthorized();$this->putJson($base.'/1',[])->assertUnauthorized();$this->deleteJson($base.'/1')->assertUnauthorized();}
 public function test_wrong_admin_password_rejected(): void {$u=User::factory()->create(['email'=>'qa-admin@example.test','password'=>'known-qa-password']);$u->is_admin=true;$u->save();$this->postJson('/api/v1/admin/login',['email'=>$u->email,'password'=>'wrong-qa-password'])->assertUnprocessable()->assertJsonPath('errors.email.0','Invalid credentials.');$this->assertGuest();}
 public function test_used_media_in_soft_deleted_content_is_protected(): void {$this->admin();Storage::fake('public');$media=Media::create(['file_name'=>'qa.png','original_name'=>'qa.png','mime_type'=>'image/png','file_size'=>2,'file_path'=>'media/qa.png']);$project=Project::create(['title'=>'QA','slug'=>'qa','thumbnail'=>'media/qa.png']);$project->delete();$this->deleteJson('/api/v1/admin/media/'.$media->id)->assertStatus(409);}

 public function test_array_foreign_key_is_rejected(): void {$this->admin();$category=ServiceCategory::create(['name'=>'QA','slug'=>'qa']);$this->postJson('/api/v1/admin/content/services',['title'=>'QA','slug'=>'qa','status'=>'draft','category_id'=>[$category->id]])->assertUnprocessable();}
 public function test_array_service_slug_is_rejected(): void {config(['inquiries.enabled'=>true]);$data=$this->inquiry();$data['service_needed']=['website'];$this->postJson('/api/v1/contact',$data)->assertUnprocessable();$this->assertDatabaseCount('contact_messages',0);}
}
