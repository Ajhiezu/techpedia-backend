<?php
namespace Tests\Feature;
use App\Models\{User,Service,Post,Project,ContactMessage,SiteSetting};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ContentApiTest extends TestCase {
 use RefreshDatabase;
 private function service(array $data=[]): Service {
  return Service::create(array_merge(['title'=>'Website','slug'=>'website','status'=>'published'],$data));
 }
 public function test_public_services_exclude_drafts(): void {
  $this->service();$this->service(['slug'=>'private','status'=>'draft']);
  $this->getJson('/api/v1/services')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.slug','website');
 }
 public function test_draft_detail_is_not_public(): void {
  $this->service(['status'=>'draft']);$this->getJson('/api/v1/services/website')->assertNotFound();
 }
 public function test_future_publication_is_not_public(): void {
  $author=User::factory()->create();
  Post::create(['title'=>'Future','slug'=>'future','author_id'=>$author->id,'content'=>'Secret','status'=>'published','published_at'=>now()->addDay()]);
  $this->getJson('/api/v1/posts/future')->assertNotFound();
 }
 public function test_private_settings_are_not_exposed(): void {
  SiteSetting::create(['key'=>'internal_secret','value'=>'private','type'=>'text']);
  $this->getJson('/api/v1/settings')->assertOk()->assertDontSee('internal_secret')->assertDontSee('private');
 }
 public function test_anonymous_admin_request_is_unauthorized(): void {
  $this->getJson('/api/v1/admin/content/services')->assertUnauthorized();
 }
 public function test_regular_user_cannot_manage_content(): void {
  $this->actingAs(User::factory()->create())->postJson('/api/v1/admin/content/services',['title'=>'Hidden'])->assertForbidden();
 }
 public function test_admin_can_create_and_update_content_with_unique_slug_validation(): void {
  $admin=User::factory()->create();$admin->is_admin=true;$admin->save();$this->actingAs($admin);
  $response=$this->postJson('/api/v1/admin/content/services',['title'=>'Web','slug'=>'web','status'=>'draft'])->assertCreated();
  $this->putJson('/api/v1/admin/content/services/'.$response->json('data.id'),['title'=>'Web updated','slug'=>'web','status'=>'published'])->assertOk();
  $this->postJson('/api/v1/admin/content/services',['title'=>'Duplicate','slug'=>'web','status'=>'draft'])->assertUnprocessable();
 }
 public function test_unknown_content_resource_is_rejected(): void {
  $admin=User::factory()->create();$admin->is_admin=true;$admin->save();
  $this->actingAs($admin)->getJson('/api/v1/admin/content/users')->assertNotFound();
 }
 public function test_contact_is_disabled_until_configured(): void {
  config(['inquiries.enabled'=>false]);$this->postJson('/api/v1/contact',[])->assertStatus(503);$this->assertDatabaseCount('contact_messages',0);
 }
 private function inquiry(): array {
  $this->service();return ['name'=>'A Person','email'=>'person@example.test','service_needed'=>'website','message'=>'A real project inquiry for testing.','consent'=>true];
 }
 public function test_contact_is_saved_without_exposing_personal_data(): void {
  config(['inquiries.enabled'=>true]);$data=$this->inquiry();
  $this->postJson('/api/v1/contact',$data)->assertCreated()->assertDontSee($data['email']);
  $this->assertDatabaseHas('contact_messages',['email'=>$data['email'],'status'=>'new']);
 }
 public function test_contact_requires_consent_and_valid_email(): void {
  config(['inquiries.enabled'=>true]);$data=$this->inquiry();$data['consent']=false;$data['email']='invalid';
  $this->postJson('/api/v1/contact',$data)->assertUnprocessable()->assertJsonValidationErrors(['email','consent']);$this->assertDatabaseCount('contact_messages',0);
 }
 public function test_honeypot_rejects_submission(): void {
  config(['inquiries.enabled'=>true]);$data=$this->inquiry();$data['website']='https://spam.example';
  $this->postJson('/api/v1/contact',$data)->assertUnprocessable();$this->assertDatabaseCount('contact_messages',0);
 }
 public function test_login_rejects_non_admin_credentials(): void {
  User::factory()->create(['email'=>'user@example.test','password'=>'password']);
  $this->postJson('/api/v1/admin/login',['email'=>'user@example.test','password'=>'password'])->assertUnprocessable();
 }
 public function test_admin_login(): void {
  $admin=User::factory()->create(['email'=>'admin@example.test','password'=>'password']);$admin->is_admin=true;$admin->save();
  $this->postJson('/api/v1/admin/login',['email'=>'admin@example.test','password'=>'password'])->assertOk();$this->assertAuthenticatedAs($admin);
 }
 public function test_contact_notes_are_private(): void {
  $message=ContactMessage::create(['name'=>'Person','email'=>'person@example.test','message'=>'Private inquiry']);
  $this->getJson('/api/v1/admin/messages/'.$message->id)->assertUnauthorized();
 }

 public function test_non_admin_cannot_promote_their_account_through_content_api(): void {
  $this->actingAs(User::factory()->create())->postJson('/api/v1/admin/content/users',['is_admin'=>true])->assertForbidden();
 }
 public function test_dotted_resource_name_is_not_a_config_lookup(): void {
  $admin=User::factory()->create();$admin->is_admin=true;$admin->save();
  $this->actingAs($admin)->getJson('/api/v1/admin/content/services.model')->assertNotFound();
 }
 public function test_admin_image_upload_is_stored_and_can_be_deleted(): void {
  \Illuminate\Support\Facades\Storage::fake('public');
  $admin=User::factory()->create();$admin->is_admin=true;$admin->save();$this->actingAs($admin);
  $image=\Illuminate\Http\UploadedFile::fake()->image('image.png');
  $result=$this->post('/api/v1/admin/media',['file'=>$image,'alt_text'=>'Test image'],['Accept'=>'application/json'])->assertCreated();
  \Illuminate\Support\Facades\Storage::disk('public')->assertExists($result->json('data.file_path'));
  $this->deleteJson('/api/v1/admin/media/'.$result->json('data.id'))->assertNoContent();
  \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($result->json('data.file_path'));
 }
 public function test_script_upload_is_rejected(): void {
  $admin=User::factory()->create();$admin->is_admin=true;$admin->save();
  $file=\Illuminate\Http\UploadedFile::fake()->createWithContent('script.svg','<svg onload="alert(1)"></svg>');
  $this->actingAs($admin)->post('/api/v1/admin/media',['file'=>$file],['Accept'=>'application/json'])->assertUnprocessable();
 }
}
