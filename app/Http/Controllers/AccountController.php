<?php

namespace App\Http\Controllers;

use App\Models\DailyDelve;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A player's own data: download all of it, or delete the account and everything tied to it. */
class AccountController extends Controller
{
    public function export(Request $request): JsonResponse
    {
        $user = $request->user()->load(['character', 'storyPosts']);
        $data = [
            'exported_at' => now()->toIso8601String(),
            'account' => $user->makeHidden(['character', 'storyPosts'])->makeVisible(['google_id', 'nikniq_id'])->makeHidden(['password', 'remember_token'])->toArray(),
            'hero' => $user->character?->toArray(),
            'story_posts' => $user->storyPosts->map->only(['body', 'created_at'])->all(),
            'daily_delves' => $user->character ? DailyDelve::where('character_id', $user->character->id)->orderBy('day')->get()->toArray() : [],
        ];

        return response()->json($data, 200, ['Content-Disposition' => 'attachment; filename="dungeon-affair-my-data.json"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        $expected = $user->character?->name ?? $user->email;
        $request->validate(['confirm' => ['required', 'string', function ($attr, $value, $fail) use ($expected) {
            if (mb_strtolower(trim($value)) !== mb_strtolower($expected)) {
                $fail('Type the name exactly as shown to confirm.');
            }
        }]]);
        abort_if($user->is_admin && \App\Models\User::where('is_admin', true)->count() === 1, 422, 'You are the only admin: grant someone else admin before deleting this account.');

        logger()->info('account deleted by its owner', ['user' => $user->id]);
        Auth::logout();
        $user->delete();   // hero, posts, delves and multiplayer rows cascade; monuments keep the builder's name only
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Your account and hero have been deleted.');
    }
}
