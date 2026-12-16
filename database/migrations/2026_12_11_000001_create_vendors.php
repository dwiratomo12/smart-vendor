<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('vendors', function(Blueprint $t) {
   $t->id();
   foreach(['name','address','phone','fax','business','email','contact'] as $c) $t->text($c)->default('');
   $t->string('category')->default('Perlu review')->index();
   $t->text('category_reason')->default('');
   $t->boolean('category_confirmed')->default(false);
   $t->text('source_json'); $t->timestamps();
  });
  Schema::create('category_changes', function(Blueprint $t) {
   $t->id(); $t->foreignId('vendor_id')->constrained(); $t->foreignId('user_id')->constrained();
   $t->string('old_category'); $t->string('new_category'); $t->timestamps();
  });
 }
 public function down(): void { Schema::dropIfExists('category_changes'); Schema::dropIfExists('vendors'); }
};
