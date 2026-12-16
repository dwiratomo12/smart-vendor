@extends('layout')
@section('content')
<h1>Kelola kategori</h1>
<p class="muted">Kelompokkan vendor berdasarkan kebutuhan bisnis. Kategori yang masih digunakan tidak dapat dihapus.</p>
<form method="post" action="/categories" class="editor">@csrf<label for="new-category">Kategori baru</label><input id="new-category" name="name" maxlength="255" value="{{old('name')}}" required><button>Tambah kategori</button></form>
@forelse($categories as $c)<section class="editor"><h2>{{$c->name}}</h2>
<form method="post" action="/categories/{{$c->id}}/update">@csrf<label for="category-{{$c->id}}">Nama kategori</label><input id="category-{{$c->id}}" name="name" maxlength="255" value="{{$c->name}}" required><button>Simpan nama</button></form>
<form method="post" action="/categories/{{$c->id}}/delete">@csrf<label><input type="checkbox" name="confirm" value="1" required> Saya konfirmasi hapus kategori ini.</label><button class="secondary">Hapus kategori</button></form></section>
@empty<p>Belum ada kategori. Tambahkan kategori sebelum mengisi vendor.</p>@endforelse
@endsection
