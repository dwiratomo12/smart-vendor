@extends('layout')
@section('content')
<h1>Kelola user</h1><p class="muted">Kelola akun dan hak akses tim Anda. Gunakan akun individual agar aktivitas dapat ditelusuri.</p>
@foreach(collect([null])->concat($users) as $u)
<section class="editor"><h2>{{$u ? $u->name : 'Tambah user'}}</h2><form method="post" action="{{$u ? '/users/'.$u->id.'/update' : '/users'}}">@csrf
<label for="username-{{$u?->id ?? 'new'}}">Username</label><input id="username-{{$u?->id ?? 'new'}}" name="username" maxlength="60" pattern="[a-zA-Z0-9_.-]+" value="{{$u ? str_replace('@vendor.local','',$u->email) : old('username')}}" required>
<label for="role-{{$u?->id ?? 'new'}}">Role</label><select id="role-{{$u?->id ?? 'new'}}" name="role"><option value="scm" @selected($u?->role==='scm')>SCM</option><option value="admin" @selected($u?->role==='admin')>Admin</option></select>
<label for="password-{{$u?->id ?? 'new'}}">{{$u ? 'Password baru (kosongkan bila tetap)' : 'Password, minimal 10 karakter'}}</label><input id="password-{{$u?->id ?? 'new'}}" name="password" type="password" autocomplete="new-password" minlength="10" maxlength="200" @required(!$u)><button>Simpan user</button></form>
@if($u)<form method="post" action="/users/{{$u->id}}/delete">@csrf<label><input name="confirm" type="checkbox" value="1" required> Saya konfirmasi hapus akses user ini.</label><button class="secondary">Hapus user</button></form>@endif</section>
@endforeach
@endsection
