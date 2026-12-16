<?php
namespace App;
use Illuminate\Support\Facades\{Auth,DB};
final class VendorAudit {
 public static function record(int $id,string $action,?object $before,object $after): void {
  $fields=['name','business','address','phone','fax','email','contact','category','category_confirmed','category_reason','archived_at'];
  $snapshot=fn($row)=>$row ? array_intersect_key((array)$row,array_flip($fields)) : null;
  $old=$snapshot($before);$new=$snapshot($after);
  if($old===$new)return;
  DB::table('vendor_activity')->insert(['vendor_id'=>$id,'user_id'=>Auth::id(),'actor'=>Auth::user()->email,'action'=>$action,'before_json'=>$old===null?null:json_encode($old,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'after_json'=>json_encode($new,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),'created_at'=>now()]);
 }
}
