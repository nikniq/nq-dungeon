@extends('layouts.app')
@section('title', 'The torch burned out — Dungeon Affair')
@section('content')
<div class="error-page">
  <p class="error-code">419</p>
  <h2>The torch burned out</h2>
  <p>Your page sat open too long and its form expired. Go back, reload and try again.</p>
  <p><a class="button" href="{{ route('game') }}">Play</a> <a href="{{ route('home') }}">Front page</a></p>
</div>
@endsection
