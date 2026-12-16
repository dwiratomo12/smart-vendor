<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class DirectoryAccess {
 public function handle(Request $request, Closure $next) {
  $user=DB::table('users')->where('id',$request->user()->id)->whereNull('deleted_at')->first();
  abort_unless($user && in_array($user->role,['admin','scm'],true),403);
  $request->user()->role=$user->role;
  return $next($request);
 }
}
