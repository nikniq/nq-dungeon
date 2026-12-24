@extends('layouts.app')
@section('title', 'The door is barred — Dungeon Affair')
@section('content')
<div class="error-page">
  <p class="error-code">403</p>
  <h2>The door is barred</h2>
  <p>You do not have the key for this room.</p>
  <p><a class="button" href="{{ route('game') }}">Play</a> <a href="{{ route('home') }}">Front page</a></p>
</div>
@endsection
