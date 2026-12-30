<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('users', function (Blueprint $table) { $table->boolean('is_admin')->default(false); });
  Schema::create('service_categories', function (Blueprint $table) {
   $table->id();
   $table->string('name', 255);
   $table->string('slug', 255)->unique();
   $table->text('description')->nullable();
   $table->integer('sort_order')->default(0);
   $table->boolean('is_active')->default(1)->index();
   $table->timestamps();
  });
  Schema::create('services', function (Blueprint $table) {
   $table->id();
   $table->foreignId('category_id')->nullable()->constrained('service_categories')->nullOnDelete();
   $table->string('title', 255);
   $table->string('slug', 255)->unique();
   $table->string('short_description', 500)->nullable();
   $table->longText('description')->nullable();
   $table->string('thumbnail', 255)->nullable();
   $table->string('icon_name', 100)->nullable();
   $table->json('features')->nullable();
   $table->json('benefits')->nullable();
   $table->boolean('is_featured')->default(0);
   $table->enum('status', ['draft','published'])->default('draft')->index();
   $table->integer('sort_order')->default(0);
   $table->string('meta_title', 255)->nullable();
   $table->string('meta_description', 500)->nullable();
   $table->timestamps();
  });
  Schema::create('project_categories', function (Blueprint $table) {
   $table->id();
   $table->string('name', 255);
   $table->string('slug', 255)->unique();
   $table->text('description')->nullable();
   $table->integer('sort_order')->default(0);
   $table->boolean('is_active')->default(1)->index();
   $table->timestamps();
  });
  Schema::create('projects', function (Blueprint $table) {
   $table->id();
   $table->foreignId('category_id')->nullable()->constrained('project_categories')->nullOnDelete();
   $table->string('title', 255);
   $table->string('slug', 255)->unique();
   $table->string('short_description', 500)->nullable();
   $table->text('overview')->nullable();
   $table->text('challenge')->nullable();
   $table->text('solution')->nullable();
   $table->text('results')->nullable();
   $table->string('thumbnail', 255)->nullable();
   $table->string('project_url', 255)->nullable();
   $table->enum('status', ['draft','published'])->default('draft')->index();
   $table->boolean('is_featured')->default(0);
   $table->timestamp('published_at')->nullable()->index();
   $table->integer('sort_order')->default(0);
   $table->string('meta_title', 255)->nullable();
   $table->string('meta_description', 500)->nullable();
   $table->softDeletes();
   $table->timestamps();
  });
  Schema::create('project_images', function (Blueprint $table) {
   $table->id();
   $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
   $table->string('file_path', 255);
   $table->string('caption', 255)->nullable();
   $table->integer('sort_order')->default(0);
   $table->timestamps();
  });
  Schema::create('project_technologies', function (Blueprint $table) {
   $table->id();
   $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
   $table->string('name', 100);
   $table->integer('sort_order')->default(0);
   $table->timestamps();
  });
  Schema::create('categories', function (Blueprint $table) {
   $table->id();
   $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
   $table->string('name', 255);
   $table->string('slug', 255)->unique();
   $table->text('description')->nullable();
   $table->enum('type', ['blog','service','project'])->default('blog');
   $table->integer('sort_order')->default(0);
   $table->boolean('is_active')->default(1)->index();
   $table->timestamps();
  });
  Schema::create('tags', function (Blueprint $table) {
   $table->id();
   $table->string('name', 100)->unique();
   $table->string('slug', 100)->unique();
   $table->timestamps();
  });
  Schema::create('posts', function (Blueprint $table) {
   $table->id();
   $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
   $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
   $table->string('title', 255);
   $table->string('slug', 255)->unique();
   $table->text('excerpt')->nullable();
   $table->longText('content');
   $table->string('featured_image', 255)->nullable();
   $table->enum('status', ['draft','published','scheduled'])->default('draft')->index();
   $table->timestamp('published_at')->nullable()->index();
   $table->integer('reading_time_minutes')->nullable();
   $table->boolean('is_featured')->default(0);
   $table->string('meta_title', 255)->nullable();
   $table->string('meta_description', 500)->nullable();
   $table->softDeletes();
   $table->timestamps();
  });
  Schema::create('post_tag', function (Blueprint $table) {
   $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
   $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
   $table->primary(['post_id', 'tag_id']);
  });
  Schema::create('faq_categories', function (Blueprint $table) {
   $table->id();
   $table->string('name', 255);
   $table->string('slug', 255)->unique();
   $table->integer('sort_order')->default(0);
   $table->boolean('is_active')->default(1)->index();
   $table->timestamps();
  });
  Schema::create('faqs', function (Blueprint $table) {
   $table->id();
   $table->foreignId('category_id')->nullable()->constrained('faq_categories')->nullOnDelete();
   $table->text('question');
   $table->text('answer');
   $table->integer('sort_order')->default(0);
   $table->boolean('is_active')->default(1)->index();
   $table->timestamps();
  });
  Schema::create('testimonials', function (Blueprint $table) {
   $table->id();
   $table->string('client_name', 255);
   $table->string('client_title', 255)->nullable();
   $table->string('client_company', 255)->nullable();
   $table->text('content');
   $table->integer('rating')->default(5);
   $table->string('photo', 255)->nullable();
   $table->boolean('is_published')->default(0)->index();
   $table->integer('sort_order')->default(0);
   $table->timestamps();
  });
  Schema::create('contact_messages', function (Blueprint $table) {
   $table->id();
   $table->string('name', 255);
   $table->string('email', 255);
   $table->string('company', 255)->nullable();
   $table->string('service_needed', 255)->nullable();
   $table->string('budget', 100)->nullable();
   $table->text('message');
   $table->enum('status', ['new','read','in_progress','replied','closed'])->default('new')->index();
   $table->string('ip_address', 45)->nullable();
   $table->text('user_agent')->nullable();
   $table->timestamps();
  });
  Schema::create('contact_message_notes', function (Blueprint $table) {
   $table->id();
   $table->foreignId('message_id')->constrained('contact_messages')->cascadeOnDelete();
   $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
   $table->text('note');
   $table->timestamps();
  });
  Schema::create('media', function (Blueprint $table) {
   $table->id();
   $table->string('file_name', 255);
   $table->string('original_name', 255);
   $table->string('mime_type', 100);
   $table->unsignedBigInteger('file_size');
   $table->string('file_path', 500);
   $table->string('alt_text', 255)->nullable();
   $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
   $table->timestamps();
  });
  Schema::create('site_settings', function (Blueprint $table) {
   $table->id();
   $table->string('key', 255)->unique();
   $table->text('value')->nullable();
   $table->enum('type', ['text','json','boolean','integer'])->default('text');
   $table->string('description', 500)->nullable();
   $table->timestamps();
  });
 }
 public function down(): void {
  Schema::dropIfExists('site_settings');
  Schema::dropIfExists('media');
  Schema::dropIfExists('contact_message_notes');
  Schema::dropIfExists('contact_messages');
  Schema::dropIfExists('testimonials');
  Schema::dropIfExists('faqs');
  Schema::dropIfExists('faq_categories');
  Schema::dropIfExists('post_tag');
  Schema::dropIfExists('posts');
  Schema::dropIfExists('tags');
  Schema::dropIfExists('categories');
  Schema::dropIfExists('project_technologies');
  Schema::dropIfExists('project_images');
  Schema::dropIfExists('projects');
  Schema::dropIfExists('project_categories');
  Schema::dropIfExists('services');
  Schema::dropIfExists('service_categories');
  Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
 }
};
