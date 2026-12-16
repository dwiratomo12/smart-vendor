<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('vendor_activity',function(Blueprint $t){$t->id();$t->foreignId('vendor_id')->constrained('vendors');$t->foreignId('user_id')->constrained('users');$t->string('actor');$t->string('action');$t->text('before_json')->nullable();$t->text('after_json')->nullable();$t->timestamp('created_at');});}
 public function down(): void {throw new RuntimeException('Audit history must be retained.');}
};
