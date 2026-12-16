<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS categories_name_lower_unique ON categories (lower(name))');
  DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS users_email_lower_unique ON users (lower(email))');
  if(DB::getDriverName()==='pgsql') {
   DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin','scm'))");
   DB::statement('CREATE INDEX IF NOT EXISTS category_changes_vendor_id_index ON category_changes (vendor_id)');
   DB::statement('CREATE INDEX IF NOT EXISTS category_changes_user_id_index ON category_changes (user_id)');
   DB::statement('CREATE INDEX IF NOT EXISTS vendor_activity_vendor_id_index ON vendor_activity (vendor_id)');
   DB::statement('CREATE INDEX IF NOT EXISTS vendor_activity_user_id_index ON vendor_activity (user_id)');
  }
 }
 public function down(): void {throw new RuntimeException('Restore a verified backup instead of removing identity safeguards.');}
};
