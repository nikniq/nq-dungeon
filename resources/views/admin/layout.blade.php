@extends('layouts.app')
@section('title', $title.' — Admin — Dungeon Affair')
@section('body-class', 'wide')
@section('content')
<div class="admin">
  <nav class="admin-nav" aria-label="Admin">
    <p class="admin-nav-h">Manage</p>
    <a href="{{ route('admin.index') }}" class="{{ request()->routeIs('admin.index') ? 'on' : '' }}">Overview</a>
    <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'on' : '' }}">Users</a>
    <a href="{{ route('admin.heroes') }}" class="{{ request()->routeIs('admin.heroes') ? 'on' : '' }}">Heroes</a>
    <a href="{{ route('admin.posts') }}" class="{{ request()->routeIs('admin.posts') ? 'on' : '' }}">Story posts</a>
    <a href="{{ route('admin.structures') }}" class="{{ request()->routeIs('admin.structures') ? 'on' : '' }}">Structures</a>
    <p class="admin-nav-h">Insights</p>
    @foreach (['sales' => 'Sales', 'marketing' => 'Marketing', 'usage' => 'Usage', 'reports' => 'Reports', 'health' => 'Health', 'cache' => 'Cache', 'logs' => 'Logs'] as $r => $label)
      <a href="{{ route('admin.'.$r) }}" class="{{ request()->routeIs('admin.'.$r.'*') ? 'on' : '' }}">{{ $label }}</a>
    @endforeach
  </nav>
  <div class="admin-main">
    <h2>{{ $title }}</h2>
    @yield('admin')
  </div>
</div>
@endsection
