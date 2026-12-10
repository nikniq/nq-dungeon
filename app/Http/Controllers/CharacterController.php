<?php

namespace App\Http\Controllers;

use App\Models\Character;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CharacterController extends Controller
{
    /** The signed-in player's character, created on demand for accounts that predate it. */
    private function current(Request $request): Character
    {
        return $request->user()->character()->firstOrCreate([], ['name' => $request->user()->name]);
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->current($request));
    }

    /**
     * The game posts its state while a run is in progress and at the end of one.
     * event: 'progress' (periodic, on floor change, on page hide), 'death' or 'win'.
     * floor 0 is the town square: a hero there is between dives.
     */
    private function validateSave(Request $request): array
    {
        return $request->validate([
            'event' => ['required', 'in:progress,death,win'],
            'floor' => ['required', 'integer', 'min:0', 'max:99'],
            'level' => ['required', 'integer', 'min:1', 'max:999'],
            'xp' => ['required', 'integer', 'min:0'],
            'gold' => ['required', 'integer', 'min:0'],
            'hp' => ['required', 'integer', 'min:0', 'max:9999'],
            'max_hp' => ['required', 'integer', 'min:1', 'max:9999'],
            'atk' => ['required', 'integer', 'min:1', 'max:999'],
            'kills' => ['required', 'integer', 'min:0'],
            'class' => ['nullable', Rule::in(Character::CLASSES)],
            'weapon' => ['nullable', fn ($a, $v, $fail) => Character::validItem($v, ['weapons']) || $fail('Unknown weapon.')],
            'armor' => ['nullable', fn ($a, $v, $fail) => Character::validItem($v, ['armor']) || $fail('Unknown armour.')],
            'bag' => ['present', 'array', 'max:48'],   // Packrat adds slots and quest relics land in the bag unchecked; the game enforces its own size, this only stops abuse
            'quests' => ['nullable', 'array', 'max:12'],
            'quests.*.id' => ['required', 'string', 'max:60'],
            'quests.*.kind' => ['required', Rule::in(['clear', 'slay', 'boss', 'bounty', 'deliver', 'fetch'])],
            'quests.*.label' => ['required', 'string', 'max:120'],
            'quests.*.need' => ['required', 'integer', 'min:1', 'max:999'],
            'quests.*.have' => ['required', 'integer', 'min:0', 'max:999'],
            'quests.*.done' => ['required', 'boolean'],
            'quests.*.target' => ['nullable', 'string', 'max:60'],
            'quests.*.giver' => ['nullable', 'string', 'max:60'],
            'quests.*.reward' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'quests_done' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'perks' => ['nullable', 'array', 'max:1200'],   // one a level, and levels go to 999
            'perks.*' => ['string', 'max:24', 'regex:/^[a-z_]+$/'],
            'achievements' => ['nullable', 'array', 'max:300'],
            'achievements.*' => ['string', 'max:24', 'regex:/^[a-z_0-9]+$/'],
            'meta' => ['nullable', 'array', 'max:64'],   // one key per system; raise this when a new one is added
            'meta.visited' => ['nullable', 'array', 'max:80'],
            'meta.visited.*' => ['string', 'max:16', 'regex:/^-?\d+,-?\d+$/'],
            'meta.second_wind' => ['nullable', 'boolean'],
            // story and exploration progress
            'meta.story' => ['nullable', 'array'],
            'meta.story.ch' => ['required_with:meta.story', 'integer', 'min:0', 'max:5'],
            'meta.story.phase' => ['required_with:meta.story', Rule::in(['summons', 'seek', 'return', 'done'])],
            'meta.story.riders' => ['nullable', 'integer', 'min:0', 'max:5'],
            'meta.story.ambushed' => ['nullable', 'boolean'],
            'meta.story.mercy' => ['nullable', 'integer', 'min:0', 'max:10'],
            'meta.story.justice' => ['nullable', 'integer', 'min:0', 'max:10'],
            'meta.story.told' => ['nullable', 'integer', 'min:0', 'max:5'],
            'meta.story.heard' => ['nullable', 'boolean'],
            'meta.rescued' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'meta.lairs' => ['nullable', 'array:known,slain'],
            'meta.lairs.known' => ['nullable', 'array', 'max:12'],
            'meta.lairs.known.*' => ['string', 'max:20'],
            'meta.lairs.slain' => ['nullable', 'array', 'max:12'],
            'meta.lairs.slain.*' => ['string', 'max:20'],
            'meta.act2' => ['nullable', 'array'],
            'meta.act2.s' => ['required_with:meta.act2', 'integer', 'min:0', 'max:6'],
            'meta.act2.n' => ['nullable', 'integer', 'min:0', 'max:100'],
            'meta.act2.told' => ['nullable', 'boolean'],
            'meta.places' => ['nullable', 'array', 'max:400'],
            'meta.places.*' => ['string', 'max:24', 'regex:/^-?\d+,-?\d+$/'],
            'meta.looted' => ['nullable', 'array', 'max:400'],
            'meta.looted.*' => ['string', 'max:24', 'regex:/^-?\d+,-?\d+$/'],
            'meta.found' => ['nullable', 'array', 'max:20'],
            'meta.found.*' => [Rule::in(array_keys(config('items.relics')))],
            'meta.bestiary' => ['nullable', 'array', 'max:120'],
            'meta.bestiary.*' => ['integer', 'min:0', 'max:1000000'],
            'meta.blessing' => ['nullable', 'array'],
            'meta.blessing.turns' => ['required_with:meta.blessing', 'integer', 'min:0', 'max:5000'],
            'meta.blessing.atk' => ['required_with:meta.blessing', 'integer', 'min:0', 'max:10'],
            'meta.blessing.def' => ['nullable', 'integer', 'min:0', 'max:10'],
            'meta.blessing.name' => ['nullable', 'string', 'max:40'],
            'meta.encounters' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'meta.room' => ['nullable', 'boolean'],
            'meta.stash' => ['nullable', 'array', 'max:50'],   // 20, plus three chest upgrades of 10
            'meta.pack' => ['nullable', 'integer', 'min:0', 'max:4'],
            'meta.chest' => ['nullable', 'integer', 'min:0', 'max:3'],
            'meta.stash.*' => [fn ($a, $v, $fail) => Character::validItem($v, ['weapons', 'armor', 'consumables', 'relics']) || $fail('Unknown item.')],
            'meta.deepest' => ['nullable', 'integer', 'min:0', 'max:99'],
            'meta.game' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'meta.fairs' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'meta.watches' => ['nullable', 'integer', 'min:0', 'max:100000'],
            // towns whose bounty beast is dead: never posted again
            'meta.bounties' => ['nullable', 'array', 'max:2000'],
            'meta.bounties.*' => ['string', 'max:16', 'regex:/^-?\d+,-?\d+$/'],
            // the hero's chronicle: newest last, capped in the game at 80 entries
            'meta.chronicle' => ['nullable', 'array', 'max:80'],
            'meta.chronicle.*' => ['array:lv,at,t,ts'],
            'meta.chronicle.*.lv' => ['required', 'integer', 'min:1', 'max:20000'],
            'meta.chronicle.*.at' => ['nullable', 'string', 'max:60'],
            'meta.chronicle.*.t' => ['required', 'string', 'max:200'],
            'meta.chronicle.*.ts' => ['nullable', 'integer', 'min:0'],
            'meta.nemesis' => ['nullable', 'array:foe,slain'],
            'meta.nemesis.slain' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'meta.nemesis.foe' => ['nullable', 'array:kind,name,gold,wins,lvl'],
            'meta.nemesis.foe.kind' => ['required_with:meta.nemesis.foe', 'string', 'max:24'],
            'meta.nemesis.foe.name' => ['required_with:meta.nemesis.foe', 'string', 'max:24'],
            'meta.nemesis.foe.gold' => ['required_with:meta.nemesis.foe', 'integer', 'min:0', 'max:1000000'],
            'meta.nemesis.foe.wins' => ['required_with:meta.nemesis.foe', 'integer', 'min:1', 'max:100000'],
            'meta.nemesis.foe.lvl' => ['nullable', 'integer', 'min:1', 'max:999'],
            'meta.horse' => ['nullable', 'boolean'],
            'meta.story2' => ['nullable', 'array:s,met,mem,gift'],
            'meta.story2.s' => ['required_with:meta.story2', 'integer', 'min:0', 'max:3'],
            'meta.story2.met' => ['sometimes', 'boolean'],
            'meta.story2.mem' => ['sometimes', 'array', 'max:3'],
            'meta.story2.mem.*' => ['string', 'in:jadeseal,sunlotus,bearcharm'],
            'meta.story2.gift' => ['sometimes', 'nullable', 'string', 'in:name,breath,sleep,none'],
            'meta.story3' => ['nullable', 'array:s'],
            'meta.story3.s' => ['required_with:meta.story3', 'integer', 'min:0', 'max:2'],
            'meta.delve' => ['nullable', 'string', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'meta.story5' => ['nullable', 'array:s,n'],
            'meta.story5.s' => ['required_with:meta.story5', 'integer', 'min:0', 'max:2'],
            'meta.story5.n' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'meta.story6' => ['nullable', 'array:s,slain'],
            'meta.story6.s' => ['required_with:meta.story6', 'integer', 'min:0', 'max:2'],
            'meta.story6.slain' => ['nullable', 'array', 'max:4'],
            'meta.story6.slain.*' => ['integer', 'min:0', 'max:3'],
            'meta.story4' => ['nullable', 'array:s,closed'],
            'meta.story4.s' => ['required_with:meta.story4', 'integer', 'min:0', 'max:2'],
            'meta.story4.closed' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'meta.secrets' => ['nullable', 'array', 'max:20'],
            'meta.secrets.*' => ['string', 'max:24', 'regex:/^-?\d+,-?\d+$/'],
            'meta.charts' => ['nullable', 'array', 'max:3'],
            'meta.charts.*' => ['string', 'max:24', 'regex:/^-?\d+,-?\d+$/'],
            'meta.treasures' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'meta.ship' => ['nullable', 'array:x,y'],
            'meta.ship.x' => ['required_with:meta.ship', 'integer'],
            'meta.ship.y' => ['required_with:meta.ship', 'integer'],
            'meta.rod' => ['nullable', 'boolean'],
            'meta.forged' => ['nullable', 'boolean'],
            'meta.trials' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'meta.terra' => ['nullable', 'array', 'max:1500'],
            'meta.terra.*' => ['string', 'max:24', 'regex:/^-?\d{1,7},-?\d{1,7},[grctb]$/'],
            'meta.wood' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'meta.stone' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'meta.skills' => ['nullable', 'array', 'max:40'],
            'meta.skills.*' => ['integer', 'min:0', 'max:10'],
            'meta.war' => ['nullable', 'array'],
            'meta.war.troops' => ['nullable', 'array:'.implode(',', config('game.realms'))],
            'meta.war.troops.*' => ['integer', 'min:0', 'max:100000'],
            'meta.war.armies' => ['nullable', 'array', 'max:12'],
            'meta.war.armies.*.realm' => ['required', Rule::in(config('game.realms'))],
            'meta.war.armies.*.x' => ['required', 'integer', 'between:-1000000,1000000'],
            'meta.war.armies.*.y' => ['required', 'integer', 'between:-1000000,1000000'],
            'meta.war.armies.*.tx' => ['required', 'integer', 'between:-1000000,1000000'],
            'meta.war.armies.*.ty' => ['required', 'integer', 'between:-1000000,1000000'],
            'meta.war.armies.*.troops' => ['required', 'integer', 'min:0', 'max:100000'],
            'meta.war.armies.*.target' => ['required', 'string', 'max:24', 'regex:/^-?\d+,-?\d+$/'],
            'meta.war.armies.*.mine' => ['required', 'boolean'],
            'meta.war.routed' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'meta.war.camps' => ['nullable', 'array', 'max:500'],
            'meta.war.camps.*' => ['string', 'max:24', 'regex:/^-?\d+,-?\d+$/'],
            'meta.arena' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'meta.rq' => ['nullable', 'array:'.implode(',', config('game.realms'))],
            'meta.rq.*.s' => ['required', 'integer', 'min:0', 'max:5'],
            'meta.rq.*.n' => ['required', 'integer', 'min:0', 'max:1000000'],
            'meta.realm' => ['nullable', 'array'],
            'meta.realm.rank' => ['required_with:meta.realm', 'integer', 'min:0', 'max:3'],
            'meta.realm.standing' => ['required_with:meta.realm', 'integer', 'min:0', 'max:100000000'],
            'meta.realm.oath' => ['required_with:meta.realm', 'boolean'],
            'meta.realm.guild' => ['required_with:meta.realm', 'boolean'],
            'meta.realm.bank' => ['required_with:meta.realm', 'integer', 'min:0', 'max:100000000'],
            'meta.pets' => ['nullable', 'array', 'max:3'],
            'meta.pets.*.kind' => ['required', Rule::in(config('game.pets'))],
            // pets gain a level, +1 atk and +4/+8 max HP every 8 kills with no ceiling (petScored), so these caps
            // must allow every pet the kills cap below permits (100000 kills = level 12501, atk ~12507, max HP ~100066)
            'meta.pets.*.hp' => ['required', 'integer', 'min:0', 'max:200000'],
            'meta.pets.*.max_hp' => ['required', 'integer', 'min:1', 'max:200000'],
            'meta.pets.*.atk' => ['required', 'integer', 'min:1', 'max:20000'],
            'meta.pets.*.level' => ['required', 'integer', 'min:1', 'max:20000'],
            'meta.pets.*.kills' => ['required', 'integer', 'min:0', 'max:100000'],
            'meta.pets.*.down' => ['required', 'boolean'],
            'meta.hound' => ['nullable', 'array'],
            'meta.hound.hp' => ['required_with:meta.hound', 'integer', 'min:0', 'max:999'],
            'meta.hound.max_hp' => ['required_with:meta.hound', 'integer', 'min:1', 'max:999'],
            'meta.hound.atk' => ['required_with:meta.hound', 'integer', 'min:1', 'max:99'],
            'meta.hound.level' => ['required_with:meta.hound', 'integer', 'min:1', 'max:99'],
            'meta.hound.kills' => ['required_with:meta.hound', 'integer', 'min:0', 'max:100000'],
            'meta.hound.down' => ['required_with:meta.hound', 'boolean'],
            'title' => ['nullable', 'string', 'max:40'],
            'weapon_plus' => ['nullable', 'integer', 'min:0', 'max:3'],
            'armor_plus' => ['nullable', 'integer', 'min:0', 'max:3'],
            'wx' => ['nullable', 'integer', 'between:-100000,100000'],
            'wy' => ['nullable', 'integer', 'between:-100000,100000'],
            'home' => ['nullable', 'string', 'max:16', 'regex:/^-?\d+,-?\d+$/'],
            'bag.*' => [fn ($a, $v, $fail) => Character::validItem($v, ['weapons', 'armor', 'consumables', 'relics']) || $fail('Unknown item.')],
            'relic' => ['nullable', Rule::in(array_keys(config('items.relics')))],
        ]);
    }

    public function save(Request $request): JsonResponse
    {
        try {
            $data = $this->validateSave($request);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Illuminate\Support\Facades\Log::warning('character save rejected', ['user' => $request->user()?->id, 'errors' => $e->errors()]);
            throw $e;
        }

        $c = $this->current($request);
        $c->best_floor = max($c->best_floor, $data['floor']);
        $c->best_gold = max($c->best_gold, $data['gold']);
        $c->kills += $data['kills'];

        if ($data['event'] === 'progress') {
            if ($data['floor'] === 1 && $c->floor === 0) {
                $c->runs++;
            }
            $c->fill(collect($data)->only(['floor', 'level', 'xp', 'gold', 'hp', 'max_hp', 'atk', 'weapon', 'armor', 'relic', 'weapon_plus', 'armor_plus', 'bag', 'quests', 'quests_done', 'perks', 'achievements', 'meta', 'title', 'wx', 'wy', 'home', 'class'])->filter(fn ($v, $k) => $v !== null || in_array($k, ['weapon', 'armor', 'relic'], true))->all());
        } elseif ($data['event'] === 'win') {
            // Back to town with everything earned; only the floor resets.
            if ($c->floor === 0) {
                $c->runs++;
            }
            $c->wins++;
            $c->fill(collect($data)->only(['level', 'xp', 'gold', 'hp', 'max_hp', 'atk', 'weapon', 'armor', 'relic', 'weapon_plus', 'armor_plus', 'bag', 'quests', 'quests_done', 'perks', 'achievements', 'meta', 'title', 'wx', 'wy', 'home', 'class'])->filter(fn ($v, $k) => $v !== null || in_array($k, ['weapon', 'armor', 'relic'], true))->all());
            $c->floor = 0;
        } else {
            if ($c->floor === 0) {
                $c->runs++;
            }
            // death: the client sends the stats as they were at the moment of falling
            $c->fill(collect($data)->only(['level', 'xp', 'gold', 'max_hp', 'atk', 'weapon', 'armor', 'relic', 'weapon_plus', 'armor_plus', 'bag', 'perks', 'achievements', 'meta', 'title', 'wx', 'wy', 'home', 'class'])->filter(fn ($v, $k) => $v !== null || in_array($k, ['weapon', 'armor', 'relic'], true))->all());
            $c->fallInBattle();
            if (isset($data['quests_done'])) {
                $c->quests_done = $data['quests_done'];
            }
        }
        $c->save();

        return response()->json($c);
    }

    public function edit(Request $request): View
    {
        return view('auth.character', ['character' => $this->current($request), 'items' => config('items')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $c = $this->current($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:24', 'regex:/^[\pL\pN][\pL\pN _-]*$/u', fn ($attr, $value, $fail) => Character::nameTaken($value, $c->id) && $fail('That hero name is already taken.')],
            'bio' => ['nullable', 'string', 'max:280'],
            'class' => ['required', Rule::in(Character::CLASSES)],
        ], [], ['name' => 'hero name']);
        $c->update($data);

        return redirect()->route('character.edit')->with('status', 'Profile saved.');
    }

    public function abandon(Request $request): RedirectResponse
    {
        $c = $this->current($request);
        $c->resetRun();
        $c->save();

        return redirect()->route('character.edit')->with('status', 'Your hero starts fresh in town.');
    }
}
