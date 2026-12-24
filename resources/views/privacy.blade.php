@extends('layouts.app')
@section('title', 'Privacy — Dungeon Affair')
@section('description', 'What Dungeon Affair stores about you, why, and how to download or delete it.')
@section('content')
<div class="panel prose">
  <h2>Privacy</h2>
  <p class="muted">Last updated {{ \Carbon\Carbon::parse('2026-12-25')->format('j F Y') }}.</p>

  <h3>Playing as a guest</h3>
  <p>You can play without an account. Your game then lives only in your browser's local storage, along with your settings (volume, screen shake, tips you have seen). Nothing about your game is sent to us.</p>

  <h3>If you create an account</h3>
  <ul>
    <li><strong>Your email address</strong>, to send your sign-in links and nothing else. We do not send newsletters.</li>
    <li><strong>A password</strong>, if you set one, stored only as a one-way hash. If you sign in with Google or NikniQ we keep the account ID they give us instead.</li>
    <li><strong>Your hero</strong>: name, class, level, gear, progress and statistics. Your hero's name, bio and records are public on the <a href="{{ route('heroes.index') }}">Heroes</a> pages.</li>
    <li><strong>Things you post or build</strong>: story posts, monuments and Daily Delve scores, shown publicly with your hero's name.</li>
    <li><strong>When you were last seen</strong>, and <strong>how you first found the site</strong> (the campaign tags in the link, the site that referred you, the first page you landed on). We use these to see which places bring players.</li>
  </ul>

  <h3>Cookies and analytics</h3>
  <p>We set a session cookie to keep you signed in and to protect forms, and a "remember me" cookie if you sign in. We use Google Analytics to count visits and see which pages are used; Google sets its own cookies for that and processes the data under <a href="https://policies.google.com/privacy" rel="noopener">its privacy policy</a>. If ads are shown, they are served by Google AdSense, which may use cookies to choose them; you can turn off personalised ads in <a href="https://adssettings.google.com/" rel="noopener">Google's ad settings</a>.</p>

  <h3>Server logs and backups</h3>
  <p>Like any website, the server records requests, including IP addresses, in logs used to fix problems and stop abuse. The database is backed up daily and backups are kept for two weeks.</p>

  <h3>Your choices</h3>
  <p>Signed in, open <a href="{{ route('character.edit') }}">your profile</a> to <strong>download everything we hold about your account</strong> as a file, or to <strong>delete your account</strong>. Deleting removes your account, hero, story posts and Delve scores at once; monuments you built stay in the world with your hero's name. Deleted data leaves the daily backups within two weeks.</p>

  <h3>Contact</h3>
  <p>Questions about your data: reach us through <a href="https://nikniq.com/">nikniq.com</a>.</p>
</div>
@endsection
