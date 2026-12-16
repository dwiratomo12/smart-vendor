<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash,Route};
use Illuminate\Validation\{Rule,ValidationException};

$admin=fn()=>abort_unless(Auth::user()->role==='admin',403);
$fail=fn($message)=>throw ValidationException::withMessages(['operation'=>$message]);
$vendorFields=['name'=>255,'business'=>3000,'address'=>3000,'phone'=>255,'fax'=>255,'email'=>255,'contact'=>255];
Route::get('/vendors/create',fn()=>view('vendor-form',['vendor'=>null,'categories'=>$categories(),'fields'=>$vendorFields]));
Route::get('/vendors/{id}/edit',function(int $id) use($admin,$categories,$vendorFields){$v=DB::table('vendors')->whereNull('archived_at')->find($id);abort_unless($v,404);return view('vendor-form',['vendor'=>$v,'categories'=>$categories(),'fields'=>$vendorFields]);});
$saveVendor=function(Request $r,?int $id=null) use($admin,$vendorFields){
 $old=null;
 $rules=[];foreach($vendorFields as $field=>$max)$rules[$field]=($field==='name'?'required':'nullable')."|string|max:$max";
 $rules['category']=['required','string','max:255',Rule::exists('categories','name')];$v=$r->validate($rules);
 foreach($vendorFields as $field=>$max)$v[$field]=$v[$field]??'';
 DB::transaction(function() use($v,$id){
  $old=null;
  $category=DB::table('categories')->where('name',$v['category'])->first();abort_unless($category,422);$v['category']=$category->name;
  if($id!==null){$old=DB::table('vendors')->whereNull('archived_at')->find($id);abort_unless($old,404);if($old->category!==$v['category'])DB::table('category_changes')->insert(['vendor_id'=>$id,'user_id'=>Auth::id(),'old_category'=>$old->category,'new_category'=>$v['category'],'created_at'=>now(),'updated_at'=>now()]);}
  $v+=['category_confirmed'=>$v['category']!=='Perlu review','category_reason'=>'Diisi oleh '.Auth::user()->role.'.','updated_at'=>now()];
  if($id!==null)DB::table('vendors')->where('id',$id)->update($v);else $id=DB::table('vendors')->insertGetId($v+['source_json'=>'{}','created_at'=>now()]);
  \App\VendorAudit::record($id,$old?'edit':'tambah',$old,DB::table('vendors')->find($id));
 });return redirect('/')->with('status','Vendor berhasil disimpan.');
};
Route::post('/vendors',$saveVendor);Route::post('/vendors/{id}/update',$saveVendor);
Route::post('/vendors/{id}/delete',function(Request $r,int $id){$r->validate(['confirm'=>'required|accepted']);DB::transaction(function() use($id){$old=DB::table('vendors')->whereNull('archived_at')->find($id);abort_unless($old,404);DB::table('vendors')->where('id',$id)->update(['archived_at'=>now(),'updated_at'=>now()]);\App\VendorAudit::record($id,'arsip',$old,DB::table('vendors')->find($id));});return redirect('/')->with('status','Vendor diarsipkan, data asli tetap tersimpan.');});
Route::get('/activity',function(){return view('activity',['logs'=>DB::table('vendor_activity')->join('vendors','vendors.id','=','vendor_activity.vendor_id')->select('vendor_activity.*','vendors.name as vendor_name')->orderByDesc('vendor_activity.id')->paginate(30)]);});
Route::get('/categories',fn()=>view('categories',['categories'=>DB::table('categories')->orderBy('name')->get()]));
Route::post('/categories',function(Request $r){$v=$r->validate(['name'=>['required','string','max:255',function($attribute,$value,$reject) use($r){$q=DB::table('categories')->whereRaw('lower(name) = lower(?)',[$value]);if($r->route('id'))$q->where('id','!=',$r->route('id'));if($q->exists())$reject('Nama kategori sudah digunakan.');}]]);DB::table('categories')->insert($v+['created_at'=>now(),'updated_at'=>now()]);return back()->with('status','Kategori ditambahkan.');});
Route::post('/categories/{id}/update',function(Request $r,int $id) use($fail){
 $v=$r->validate(['name'=>['required','string','max:255',function($attribute,$value,$reject) use($r){$q=DB::table('categories')->whereRaw('lower(name) = lower(?)',[$value]);if($r->route('id'))$q->where('id','!=',$r->route('id'));if($q->exists())$reject('Nama kategori sudah digunakan.');}]]);
 DB::transaction(function() use($v,$id){$old=DB::table('categories')->find($id);abort_unless($old,404);if($old->name===$v['name'])return;
  foreach(DB::table('vendors')->where('category',$old->name)->get() as $vendor)DB::table('category_changes')->insert(['vendor_id'=>$vendor->id,'user_id'=>Auth::id(),'old_category'=>$old->name,'new_category'=>$v['name'],'created_at'=>now(),'updated_at'=>now()]);
  foreach(DB::table('vendors')->where('category',$old->name)->get() as $vendor){DB::table('vendors')->where('id',$vendor->id)->update(['category'=>$v['name'],'updated_at'=>now()]);\App\VendorAudit::record($vendor->id,'rename kategori',$vendor,DB::table('vendors')->find($vendor->id));}
  DB::table('categories')->where('id',$id)->update($v+['updated_at'=>now()]);
 });return back()->with('status','Nama kategori dan penugasan vendor diperbarui. Riwayat kategori tersimpan.');
});
Route::post('/categories/{id}/delete',function(Request $r,int $id) use($fail){$r->validate(['confirm'=>'required|accepted']);DB::transaction(function() use($id,$fail){$c=DB::table('categories')->find($id);abort_unless($c,404);if(DB::table('vendors')->where('category',$c->name)->exists())$fail('Kategori masih digunakan vendor, termasuk arsip. Pindahkan kategori vendor terlebih dahulu.');DB::table('categories')->where('id',$id)->delete();});return back()->with('status','Kategori dihapus.');});
Route::get('/users',function() use($admin){$admin();return view('users',['users'=>DB::table('users')->whereNull('deleted_at')->orderBy('name')->get()]);});
$saveUser=function(Request $r,?int $id=null) use($admin,$fail){
 $admin();$v=$r->validate(['username'=>['required','string','max:60','regex:/\A[a-zA-Z0-9_.-]+\z/'],'role'=>['required',Rule::in(['admin','scm'])],'password'=>($id?'nullable':'required').'|string|min:10|max:200']);
 DB::transaction(function() use($v,$id,$fail){
  $email=strtolower($v['username']).'@vendor.local';$duplicate=DB::table('users')->whereRaw('lower(email) = ?',[$email]);if($id)$duplicate->where('id','!=',$id);if($duplicate->exists())$fail('Username sudah digunakan.');
  if($id){$old=DB::table('users')->whereNull('deleted_at')->find($id);abort_unless($old,404);if($old->role==='admin' && $v['role']!=='admin' && ($id===Auth::id() || DB::table('users')->whereNull('deleted_at')->where('role','admin')->count()<=1))$fail('Admin tidak dapat menurunkan role sendiri atau admin terakhir.');}
  $values=['name'=>$v['username'],'email'=>$email,'role'=>$v['role'],'updated_at'=>now()];if(!empty($v['password']))$values['password']=Hash::make($v['password']);
  if($id)DB::table('users')->where('id',$id)->update($values+['remember_token'=>null]);else DB::table('users')->insert($values+['created_at'=>now()]);
 });return back()->with('status','User berhasil disimpan.');
};
Route::post('/users',$saveUser);Route::post('/users/{id}/update',$saveUser);
Route::post('/users/{id}/delete',function(Request $r,int $id) use($admin,$fail){$admin();$r->validate(['confirm'=>'required|accepted']);DB::transaction(function() use($id,$fail){$u=DB::table('users')->whereNull('deleted_at')->find($id);abort_unless($u,404);if($id===Auth::id() || ($u->role==='admin' && DB::table('users')->whereNull('deleted_at')->where('role','admin')->count()<=1))$fail('Tidak dapat menghapus akun sendiri atau admin terakhir.');DB::table('users')->where('id',$id)->update(['deleted_at'=>now(),'remember_token'=>null,'updated_at'=>now()]);});return back()->with('status','User dinonaktifkan. Riwayat audit tetap tersimpan.');});
