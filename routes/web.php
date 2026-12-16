<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Route,RateLimiter};
use Illuminate\Validation\Rule;

$categories = fn()=>DB::table('categories')->orderBy('name')->pluck('name')->all();
Route::get('/login', fn()=>Auth::check()?redirect('/'):view('login'))->name('login');
Route::post('/login', function(Request $r){
 $v=$r->validate(['username'=>'required|string|max:60','password'=>'required|string|max:200']);
 $key='vendor-login:'.$r->ip();
 if(RateLimiter::tooManyAttempts($key,5)) return back()->withErrors(['username'=>'Terlalu banyak percobaan. Tunggu satu menit.']);
 RateLimiter::hit($key,60);
 if(!Auth::attempt(['email'=>$v['username'].'@vendor.local','password'=>$v['password'],'deleted_at'=>null])) return back()->withErrors(['username'=>'Username atau password salah.']);
 RateLimiter::clear($key);$r->session()->regenerate();return redirect('/');
});
Route::middleware(['auth',\App\Http\Middleware\DirectoryAccess::class])->group(function() use($categories){
 require __DIR__.'/directory.php';
 Route::post('/logout',function(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect('/login');});
 Route::get('/',function(Request $r) use($categories){
  $categories=$categories();
  $r->validate(['q'=>'nullable|string|max:160','category'=>['nullable',Rule::in($categories)],'page'=>'nullable|integer|min:1']);
  $q=trim($r->query('q',''));$category=$r->query('category','');$query=DB::table('vendors')->whereNull('archived_at');
  // ponytail: small SCM directory uses parameterized token search; add full-text indexing when the dataset outgrows scans.
  $synonyms=['pompa'=>'pump','lumpur'=>'mud','semen'=>'cement','katup'=>'valve','pipa'=>'pipe','kabel'=>'cable','komputer'=>'komputer','pengeboran'=>'drilling','korosi'=>'corrosion','bahan kimia'=>'chemical'];
  $searchText=preg_replace('/\bbahan\s+kimia\b/iu','chemical',$q);
  foreach(preg_split('/\s+/u',$searchText,-1,PREG_SPLIT_NO_EMPTY) as $word){
   $terms=array_unique([$word,$synonyms[mb_strtolower($word)]??$word]);
   $query->where(function($sub) use($terms){foreach($terms as $term){$like='%'.str_replace(['!','%','_'],['!!','!%','!_'],$term).'%';foreach(['name','business','address','phone','email','contact'] as $col) $sub->orWhereRaw("lower($col) LIKE lower(?) ESCAPE '!'",[$like]);}});
  }
  if($category) $query->where('category',$category);
  if($r->query('export')==='csv'){
   $rows=$query->orderBy('name')->get();
   return response()->streamDownload(function() use($rows){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Vendor','Bidang usaha','Category','Status kategori','Dasar kategori','Alamat','Telepon','Fax','Email','Kontak']);foreach($rows as $v){$cells=[$v->name,$v->business,$v->category,$v->category_confirmed?'Dikonfirmasi SCM':'Saran / perlu review',$v->category_reason,$v->address,$v->phone,$v->fax,$v->email,$v->contact];fputcsv($f,array_map(fn($x)=>preg_match('/^[\s]*[=+@\-]/u',$x)?"'".$x:$x,$cells));}fclose($f);},'vendor-scm.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
  }
  return view('vendors',['vendors'=>$query->orderBy('name')->paginate(20)->withQueryString(),'q'=>$q,'category'=>$category,'categories'=>$categories,'total'=>DB::table('vendors')->whereNull('archived_at')->count(),'review'=>DB::table('vendors')->whereNull('archived_at')->where('category','Perlu review')->count()]);
 });
 Route::post('/vendors/{id}/category',function(Request $r,int $id) use($categories){
  $v=$r->validate(['category'=>['required',Rule::in($categories())]]);
  DB::transaction(function() use($v,$id){$old=DB::table('vendors')->whereNull('archived_at')->where('id',$id)->first();abort_unless($old,404);DB::table('category_changes')->insert(['vendor_id'=>$id,'user_id'=>Auth::id(),'old_category'=>$old->category,'new_category'=>$v['category'],'created_at'=>now(),'updated_at'=>now()]);DB::table('vendors')->whereNull('archived_at')->where('id',$id)->update(['category'=>$v['category'],'category_confirmed'=>$v['category']!=='Perlu review','category_reason'=>'Ditinjau oleh SCM.','updated_at'=>now()]);\App\VendorAudit::record($id,'kategori',$old,DB::table('vendors')->find($id));});
  return back()->with('status','Kategori berhasil disimpan.');
 });
});
