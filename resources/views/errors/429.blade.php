@extends('layouts.app')
@section('title', 'Catch your breath — Dungeon Affair')
@section('content')
<div class="error-page">
  <p class="error-code">429</p>
  <h2>Catch your breath</h2>
  <p>Too many requests in a short time. Wait a minute, then try again.</p>
  <p><a class="button" href="{{ route('game') }}">Play</a> <a href="{{ route('home') }}">Front page</a></p>
</div>
@endsection
