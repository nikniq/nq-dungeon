@extends('layouts.app')
@section('title', 'Lost in the dark — Dungeon Affair')
@section('content')
<div class="error-page">
  <p class="error-code">404</p>
  <h2>Lost in the dark</h2>
  <p>This passage leads nowhere. The page you wanted is not here, or it moved.</p>
  <p><a class="button" href="{{ route('game') }}">Play</a> <a href="{{ route('home') }}">Front page</a></p>
</div>
@endsection
