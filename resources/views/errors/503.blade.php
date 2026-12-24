@extends('layouts.app')
@section('title', 'The gates are shut for repairs — Dungeon Affair')
@section('content')
<div class="error-page">
  <p class="error-code">503</p>
  <h2>The gates are shut for repairs</h2>
  <p>The game is being updated. It will be back in a few minutes.</p>
  <p><a class="button" href="{{ route('game') }}">Play</a> <a href="{{ route('home') }}">Front page</a></p>
</div>
@endsection
