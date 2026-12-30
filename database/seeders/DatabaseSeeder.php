<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\Service;
use App\Models\SiteSetting;
class DatabaseSeeder extends Seeder {
 public function run(): void {
  Service::firstOrCreate(['slug'=>'website-development'],['slug'=>'website-development', 'title'=>'Website Development', 'short_description'=>'Professional websites that clarify your offer and support meaningful next steps.', 'description'=>'Information architecture, responsive interfaces, and maintainable foundations.','status'=>'published']);
  Service::firstOrCreate(['slug'=>'e-commerce-development'],['slug'=>'e-commerce-development', 'title'=>'E-Commerce Development', 'short_description'=>'Commerce experiences designed around a clear purchasing journey.', 'description'=>'Catalogs, conversion paths, and operational touchpoints.','status'=>'published']);
  Service::firstOrCreate(['slug'=>'custom-software-development'],['slug'=>'custom-software-development', 'title'=>'Custom Software Development', 'short_description'=>'Purpose-built software for workflows that need more than a generic tool.', 'description'=>'Discovery-led scope, useful interfaces, and extensible foundations.','status'=>'published']);
  Service::firstOrCreate(['slug'=>'erp-business-solutions'],['slug'=>'erp-business-solutions', 'title'=>'ERP & Business Solutions', 'short_description'=>'Business systems that bring important processes into focus.', 'description'=>'Process mapping, role-aware experiences, and data-ready structure.','status'=>'published']);
  Service::firstOrCreate(['slug'=>'ui-ux-design'],['slug'=>'ui-ux-design', 'title'=>'UI/UX Design', 'short_description'=>'Product interfaces that balance user needs and business context.', 'description'=>'Research, flows, prototypes, and implementation-ready design.','status'=>'published']);
  Service::firstOrCreate(['slug'=>'maintenance-it-support'],['slug'=>'maintenance-it-support', 'title'=>'Maintenance & IT Support', 'short_description'=>'Practical support for keeping digital products healthy over time.', 'description'=>'Prioritised maintenance, improvements, and clear communication.','status'=>'published']);
  SiteSetting::firstOrCreate(['key'=>'site_name'],['value'=>'Techpedia Project','type'=>'text']);
 }
}
