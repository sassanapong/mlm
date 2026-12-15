@extends('layouts.frontend.app')
@section('css')
<style>
  .spa .card { border-radius:14px; }
  .spa .lnk { display:flex; gap:.5rem; align-items:center; border:1px solid #e5e7eb; border-radius:10px; padding:.55rem .7rem; margin-bottom:.5rem; }
  .spa .lnk code { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:.82rem; }
</style>
@endsection
@section('conten')
<div class="bg-whiteLight page-content spa">
  <div class="container-fluid">
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
      <li class="breadcrumb-item active">Affiliate</li>
    </ol></nav>

    @if(session('ok'))<div class="alert alert-success">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    @include('frontend/_affiliate_intro')
    @include('frontend/_affiliate_hero', ['spPages' => $pages, 'form' => $form, 'saved' => $saved])
    @include('frontend/_affiliate_stats')
  </div>
</div>
@endsection
