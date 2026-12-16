@extends('layout')
@section('content')
<h1>{{$vendor ? 'Edit vendor' : 'Tambah vendor'}}</h1>
<p class="muted">Lengkapi informasi perusahaan dan kontak yang dapat dihubungi.</p>
<form method="post" action="{{$vendor ? '/vendors/'.$vendor->id.'/update' : '/vendors'}}" class="editor">
@csrf
@foreach($fields as $field=>$max)
<label for="{{$field}}">{{['name'=>'Nama vendor','business'=>'Bidang usaha','address'=>'Alamat','phone'=>'Telepon','fax'=>'Fax','email'=>'Email','contact'=>'Kontak'][$field]}}</label>
@if(in_array($field,['business','address']))<textarea id="{{$field}}" name="{{$field}}" maxlength="{{$max}}" rows="3">{{old($field,$vendor?->$field ?? '')}}</textarea>
@else<input id="{{$field}}" name="{{$field}}" maxlength="{{$max}}" value="{{old($field,$vendor?->$field ?? '')}}" @required($field==='name')>@endif
@endforeach
<label for="vendor-category">Kategori</label><select id="vendor-category" name="category" required>@foreach($categories as $c)<option @selected(old('category',$vendor?->category ?? 'Perlu review')===$c)>{{$c}}</option>@endforeach</select>
<div class="actions"><button>Simpan vendor</button><a class="secondary button" href="/">Batal</a></div>
</form>
@if($vendor)<form method="post" action="/vendors/{{$vendor->id}}/delete" class="editor">@csrf<p>Arsipkan vendor ini? Vendor tidak akan tampil pada pencarian atau CSV.</p><label><input type="checkbox" name="confirm" value="1" required> Saya konfirmasi arsip vendor ini.</label><button class="secondary">Arsipkan vendor</button></form>@endif
@endsection
