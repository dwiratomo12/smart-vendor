<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB,Hash};
return new class extends Migration {
 public function up(): void {
  Schema::table('users',function(Blueprint $t){$t->string('role')->default('scm');$t->timestamp('deleted_at')->nullable();});
  Schema::table('vendors',fn(Blueprint $t)=>$t->timestamp('archived_at')->nullable()->index());
  Schema::create('categories',function(Blueprint $t){$t->id();$name=$t->string('name');if(DB::getDriverName()==='sqlite')$name->collation('NOCASE');$name->unique();$t->timestamps();});
  foreach(DB::table('vendors')->distinct()->pluck('category')->merge(['Drilling','Production','Drilling / Production','Perlu review'])->unique() as $name) DB::table('categories')->insert(['name'=>$name,'created_at'=>now(),'updated_at'=>now()]);
  if(!DB::table('users')->where('email','admin@vendor.local')->exists()) DB::table('users')->insert(['name'=>'admin','email'=>'admin@vendor.local','password'=>Hash::make(bin2hex(random_bytes(32))),'role'=>'admin','created_at'=>now(),'updated_at'=>now()]);
 }
 public function down(): void { throw new RuntimeException('Restore the verified SQLite backup instead of dropping directory data.'); }
};
