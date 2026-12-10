<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CharacterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_high_level_hero_with_a_perk_every_level_can_still_save(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'class' => 'warrior']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 73, 'xp' => 5, 'gold' => 10, 'hp' => 300, 'max_hp' => 300, 'atk' => 120, 'kills' => 0, 'bag' => [], 'perks' => array_fill(0, 72, 'brawn'), 'achievements' => array_fill(0, 70, 'first_blood')];
        $this->actingAs($user)->postJson('/api/character', $state)->assertOk()->assertJson(['level' => 73]);
        $this->assertCount(72, $user->character->fresh()->perks);
    }

    public function test_magic_items_are_saved_named_and_validated(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'class' => 'warrior']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 5, 'xp' => 5, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 5, 'kills' => 0, 'bag' => ['chain~sturdy~1', 'potion']];
        $this->actingAs($user)->postJson('/api/character', $state + ['weapon' => 'longsword~flaming~2', 'armor' => 'plate~blessed~3'])->assertOk()->assertJson(['weapon' => 'longsword~flaming~2']);
        $this->actingAs($user)->get('/character')->assertOk()->assertSee('Flaming longsword II (+6 attack)')->assertSee('Blessed plate armor III (7 defence)')->assertSee('Sturdy chain mail');
        $this->get('/heroes/Ayla')->assertOk()->assertSee('Flaming longsword II');
        foreach (['longsword~sparkly~1', 'longsword~flaming~4', 'longsword~flaming', 'potion~flaming~1', 'fangblade~keen~1', 'longsword~sturdy~1'] as $bad) {
            $this->actingAs($user)->postJson('/api/character', $state + ['weapon' => $bad])->assertUnprocessable();
        }
        $this->actingAs($user)->postJson('/api/character', array_replace($state, ['bag' => ['plate~flaming~1']]))->assertUnprocessable();
    }

    public function test_dawnbreaker_and_the_forged_flag_save_and_show_in_the_catalogue(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'class' => 'warrior']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 30, 'xp' => 5, 'gold' => 10, 'hp' => 90, 'max_hp' => 90, 'atk' => 20, 'kills' => 0, 'bag' => [], 'weapon' => 'dawnbreaker', 'meta' => ['forged' => true, 'lairs' => ['known' => ['hilt', 'blade', 'stone'], 'slain' => ['hilt', 'blade', 'stone']]]];
        $this->actingAs($user)->postJson('/api/character', $state)->assertOk()->assertJson(['weapon' => 'dawnbreaker'])->assertJsonPath('meta.forged', true);
        $this->actingAs($user)->get('/character')->assertOk()->assertSee('Dawnbreaker');
        $this->get('/world/items')->assertOk()->assertSee('Dawnbreaker')->assertSee('Sundering')->assertSee('Cairn of the Sun');
    }

    public function test_a_save_with_every_meta_key_is_accepted(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'class' => 'warrior']);
        $meta = array_fill_keys(['visited', 'places', 'looted', 'found', 'charts', 'secrets', 'stash'], []) + ['second_wind' => false, 'room' => false, 'horse' => false, 'rod' => false, 'bestiary' => [], 'encounters' => 1, 'deepest' => 1, 'treasures' => 0, 'arena' => 0, 'rescued' => 0, 'delve' => '2026-10-21', 'story2' => ['s' => 1], 'story3' => ['s' => 1], 'story4' => ['s' => 1, 'closed' => 0], 'story5' => ['s' => 1, 'n' => 0], 'ship' => ['x' => 1, 'y' => 2], 'realm' => ['rank' => 0, 'standing' => 0, 'oath' => false, 'guild' => false, 'bank' => 0], 'pets' => [], 'rq' => [], 'war' => ['troops' => [], 'armies' => [], 'camps' => []], 'act2' => ['s' => 0], 'lairs' => ['known' => [], 'slain' => []], 'blessing' => null, 'story' => null];
        $this->assertGreaterThan(30, count($meta));
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 5, 'xp' => 5, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 5, 'kills' => 0, 'bag' => [], 'meta' => $meta];
        $this->actingAs($user)->postJson('/api/character', $state)->assertOk()->assertJsonPath('meta.delve', '2026-10-21');
    }

    public function test_an_overfull_bag_still_saves(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'class' => 'warrior']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 20, 'xp' => 5, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 5, 'kills' => 0, 'bag' => array_merge(array_fill(0, 18, 'potion'), ['sunstone', 'tideheart'])];
        $this->actingAs($user)->postJson('/api/character', $state)->assertOk();
        $this->assertCount(20, $user->character->fresh()->bag);
    }

    public function test_pets_are_saved_and_unknown_kinds_rejected(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'class' => 'warrior']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 5, 'xp' => 5, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 5, 'kills' => 0, 'bag' => []];
        $pets = [['kind' => 'bear', 'hp' => 40, 'max_hp' => 40, 'atk' => 6, 'level' => 1, 'kills' => 0, 'down' => false], ['kind' => 'hawk', 'hp' => 2, 'max_hp' => 8, 'atk' => 3, 'level' => 2, 'kills' => 9, 'down' => true]];
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['pets' => $pets]])->assertOk()->assertJson(['meta' => ['pets' => $pets]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['pets' => [['kind' => 'dragon', 'hp' => 1, 'max_hp' => 1, 'atk' => 1, 'level' => 1, 'kills' => 0, 'down' => false]]]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['pets' => array_fill(0, 4, $pets[0])]])->assertUnprocessable();
    }

    public function test_a_pet_that_has_fought_for_years_can_still_be_saved(): void
    {
        // a pet levels every 8 kills with no ceiling, so a wolf of 800 kills is at level 101 with 104 attack;
        // the old caps (level and attack 99, health 999) turned every later save into a 422
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'class' => 'warrior']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 300, 'xp' => 5, 'gold' => 10, 'hp' => 900, 'max_hp' => 900, 'atk' => 50, 'kills' => 0, 'bag' => []];
        $pets = [['kind' => 'wolf', 'hp' => 1200, 'max_hp' => 1300, 'atk' => 104, 'level' => 101, 'kills' => 800, 'down' => false]];
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['pets' => $pets]])->assertOk()->assertJsonPath('meta.pets.0.level', 101);
        $pets[0]['atk'] = 99999;
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['pets' => $pets]])->assertUnprocessable();
    }

    public function test_the_profile_page_names_relics_in_the_bag(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'class' => 'ranger', 'relic' => 'crown', 'bag' => ['sunstone', 'potion', 'fangblade']]);
        $this->actingAs($user)->get('/character')->assertOk()->assertSee('Crown of Aurum')->assertSee('Sunstone Amulet')->assertSee('Fangblade');
    }

    public function test_guest_can_play_without_an_account(): void
    {
        $this->get('/play')->assertOk()->assertSee('Playing as a guest');
    }

    public function test_registration_emails_a_link_and_the_password_is_set_after_it(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->post('/register', ['character' => 'Thorin', 'email' => 'thorin@example.com', 'class' => 'ranger'])
            ->assertOk()->assertSee('Check your email')->assertSee('thorin@example.com');
        $this->assertGuest();
        $this->assertDatabaseHas('characters', ['name' => 'Thorin', 'floor' => 0, 'level' => 1, 'class' => 'ranger']);
        $user = User::where('email', 'thorin@example.com')->first();
        $this->assertNull($user->email_verified_at);

        $url = null;
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\LoginLink::class, function ($mail) use (&$url) { $url = $mail->url; return $mail->welcome && $mail->hasTo('thorin@example.com'); });
        $this->assertStringContainsString('/verify/'.$user->id.'/', $url);

        // a password cannot be used before the link is opened
        $this->from('/login')->post('/login', ['email' => 'thorin@example.com', 'password' => 'anything'])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();

        // a tampered link is refused; the real one proves the address, signs in, and asks for a password
        $this->get(str_replace('signature=', 'signature=0', $url))->assertForbidden();
        $this->get($url)->assertRedirect('/password');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get('/password')->assertOk()->assertSee('Choose your password');
        $this->post('/password', ['password' => 'password123', 'password_confirmation' => 'password123'])->assertRedirect('/play');

        $this->post('/logout');
        $this->post('/login', ['email' => 'thorin@example.com', 'password' => 'password123'])->assertRedirect('/play');
        $this->assertAuthenticatedAs($user);
        $this->get('/play')->assertOk()->assertSee('Thorin')->assertDontSee('Playing as a guest');
    }

    public function test_an_unconfirmed_account_cannot_log_in_and_gets_a_new_link(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $user = User::factory()->create(['email' => 'late@example.com', 'password' => 'password123', 'email_verified_at' => null]);
        $this->from('/login')->post('/login', ['email' => 'late@example.com', 'password' => 'password123'])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\LoginLink::class, 1);

        // "email me a link" signs an existing hero in and lets them set a new password, and says the same for an unknown address
        $this->post('/login/link', ['email' => 'LATE@example.com'])->assertOk()->assertSee('on its way');
        $this->post('/login/link', ['email' => 'nobody@example.com'])->assertOk()->assertSee('on its way');
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\LoginLink::class, 2);
        $this->get(\App\Http\Controllers\AuthController::linkFor($user))->assertRedirect('/password');
        $this->assertAuthenticatedAs($user);
        $this->post('/password', ['password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertRedirect('/play');
        $this->post('/logout');
        $this->post('/login', ['email' => 'late@example.com', 'password' => 'newpass123'])->assertRedirect('/play');
    }

    public function test_hero_names_must_be_unique_and_safe(): void
    {
        User::factory()->create()->character()->create(['name' => 'Thorin']);

        $this->from('/register')->post('/register', ['character' => 'thorin', 'email' => 'x@example.com', 'class' => 'mage'])->assertRedirect('/register')->assertSessionHasErrors('character');
        $this->from('/register')->post('/register', ['character' => '<script>', 'email' => 'y@example.com', 'class' => 'mage'])->assertRedirect('/register')->assertSessionHasErrors('character');
        $this->assertGuest();
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'nope'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_save_api_requires_login(): void
    {
        $this->getJson('/api/character')->assertUnauthorized();
        $this->get('/api/character')->assertRedirect('/login');
    }

    public function test_run_is_saved_per_floor_and_reset_on_death(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);

        $state = ['floor' => 1, 'level' => 1, 'xp' => 0, 'gold' => 0, 'hp' => 20, 'max_hp' => 20, 'atk' => 3, 'kills' => 0, 'weapon' => null, 'armor' => null, 'bag' => []];
        $this->actingAs($user)->postJson('/api/character', ['event' => 'progress'] + $state)->assertOk()
            ->assertJson(['floor' => 1, 'runs' => 1]);

        $state = ['floor' => 3, 'level' => 2, 'xp' => 5, 'gold' => 40, 'hp' => 9, 'max_hp' => 24, 'atk' => 4, 'kills' => 6, 'weapon' => 'short_sword', 'armor' => 'leather', 'bag' => ['potion', 'dagger']];
        $this->actingAs($user)->postJson('/api/character', ['event' => 'progress'] + $state)->assertOk()
            ->assertJson(['floor' => 3, 'level' => 2, 'gold' => 40, 'hp' => 9, 'best_floor' => 3, 'kills' => 6, 'runs' => 1, 'weapon' => 'short_sword', 'armor' => 'leather', 'bag' => ['potion', 'dagger']]);

        // Reloading the page resumes from the saved floor.
        $this->actingAs($user)->getJson('/api/character')->assertOk()->assertJson(['floor' => 3, 'name' => 'Ayla']);

        // death keeps level and gear, halves gold, drops potions and active quests
        $this->actingAs($user)->postJson('/api/character', ['event' => 'death', 'kills' => 2] + $state)->assertOk()
            ->assertJson(['floor' => 0, 'level' => 2, 'gold' => 20, 'hp' => 24, 'best_floor' => 3, 'best_gold' => 40, 'kills' => 8, 'runs' => 1, 'wins' => 0, 'weapon' => 'short_sword', 'armor' => 'leather', 'bag' => ['dagger']]);
    }

    public function test_win_counts_an_escape(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'floor' => 5]);
        $state = ['event' => 'win', 'floor' => 5, 'level' => 6, 'xp' => 1, 'gold' => 300, 'hp' => 30, 'max_hp' => 40, 'atk' => 8, 'kills' => 3, 'weapon' => 'warhammer', 'armor' => 'plate', 'bag' => []];

        $this->actingAs($user)->postJson('/api/character', $state)->assertOk()
            ->assertJson(['wins' => 1, 'floor' => 0, 'best_floor' => 5, 'best_gold' => 300,
                'level' => 6, 'gold' => 300, 'weapon' => 'warhammer', 'armor' => 'plate']);
    }

    public function test_town_state_is_saved_without_starting_a_run(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 1, 'xp' => 0, 'gold' => 0, 'hp' => 20, 'max_hp' => 20, 'atk' => 3, 'kills' => 0, 'weapon' => 'dagger', 'armor' => null, 'bag' => []];

        $this->actingAs($user)->postJson('/api/character', $state)->assertOk()
            ->assertJson(['floor' => 0, 'runs' => 0, 'weapon' => 'dagger']);
    }

    public function test_save_rejects_bad_input(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/api/character', ['event' => 'cheat', 'floor' => -1])
            ->assertUnprocessable();

        $state = ['event' => 'progress', 'floor' => 1, 'level' => 1, 'xp' => 0, 'gold' => 0, 'hp' => 20, 'max_hp' => 20, 'atk' => 3, 'kills' => 0];
        $this->actingAs($user)->postJson('/api/character', $state + ['weapon' => 'lightsaber', 'armor' => null, 'bag' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('weapon');
        $this->actingAs($user)->postJson('/api/character', $state + ['weapon' => null, 'armor' => null, 'bag' => ['potion', 'excalibur']])
            ->assertUnprocessable()->assertJsonValidationErrors('bag.1');
        $this->actingAs($user)->postJson('/api/character', $state + ['weapon' => null, 'armor' => null, 'bag' => array_fill(0, 49, 'potion')])
            ->assertUnprocessable()->assertJsonValidationErrors('bag');
    }

    public function test_character_page_shows_equipment(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'floor' => 2, 'weapon' => 'mace', 'armor' => 'chain', 'bag' => ['potion', 'dagger']]);

        $this->actingAs($user)->get('/character')->assertOk()
            ->assertSee('Mace (+3 attack)')->assertSee('Chain mail (2 defence)')->assertSee('Potion, Dagger');
    }

    public function test_character_page_rename_and_abandon(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'floor' => 2, 'level' => 3]);

        $this->actingAs($user)->get('/character')->assertOk()->assertSee('Ayla')->assertSee('Floor 2,');
        $this->actingAs($user)->post('/character', ['name' => 'Ayla the Bold', 'bio' => 'Fears no goblin.', 'class' => 'mage'])->assertRedirect('/character');
        $this->actingAs($user)->post('/character/abandon')->assertRedirect('/character');
        $this->assertDatabaseHas('characters', ['name' => 'Ayla the Bold', 'bio' => 'Fears no goblin.', 'class' => 'mage', 'floor' => 0, 'level' => 1]);
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_landing_page_shows_leaderboard(): void
    {
        $this->get('/')->assertOk()->assertSee('Play free now')->assertSee('Choose your hero')->assertSee('images/home/dungeon.webp')->assertSee('images/home/play.mp4')->assertSee('play?class=mage')->assertSee('No heroes yet');

        $a = User::factory()->create(); $a->character()->create(['name' => 'Ayla', 'wins' => 2, 'best_floor' => 5]);
        $b = User::factory()->create(); $b->character()->create(['name' => 'Bram', 'wins' => 0, 'best_floor' => 3]);

        $this->get('/')->assertOk()->assertSeeInOrder(['Ayla', 'Bram'])->assertSee('All 2 heroes');
    }

    public function test_public_profile_and_directory(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'bio' => 'Fears no goblin.', 'floor' => 2, 'wins' => 1, 'weapon' => 'mace', 'armor' => 'chain']);
        User::factory()->create()->character()->create(['name' => 'Bram']);

        $this->get('/heroes/Ayla')->assertOk()
            ->assertSee('Fears no goblin.')->assertSee('Rank #1')->assertSee('Currently on floor 2')->assertSee('Mace')->assertSee('Chain mail')
            ->assertDontSee('Edit your profile');
        $this->get('/heroes/Bram')->assertOk()->assertSee('Rank #2')->assertSee('Resting in town');
        $this->get('/heroes/Nobody')->assertNotFound();
        $this->get('/heroes')->assertOk()->assertSeeInOrder(['Ayla', 'Bram']);
        $this->get('/heroes?q=bra')->assertOk()->assertSee('Bram')->assertDontSee('Ayla');

        $this->actingAs($user)->get('/heroes/Ayla')->assertOk()->assertSee('Edit your profile');
    }

    public function test_login_redirects_to_intended_page(): void
    {
        $user = User::factory()->create(['password' => 'password123']);
        $this->get('/character')->assertRedirect('/login');
        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])->assertRedirect('/character');
    }

    public function test_emptying_an_equipment_slot_is_saved(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla', 'weapon' => 'mace', 'armor' => 'chain', 'relic' => 'sunstone']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 1, 'xp' => 0, 'gold' => 0, 'hp' => 20, 'max_hp' => 20, 'atk' => 3, 'kills' => 0, 'bag' => []];

        $this->actingAs($user)->postJson('/api/character', $state + ['weapon' => null, 'armor' => null, 'relic' => null])->assertOk()
            ->assertJson(['weapon' => null, 'armor' => null, 'relic' => null]);
        $this->actingAs($user)->postJson('/api/character', $state + ['weapon' => null, 'armor' => null, 'relic' => 'not-a-relic'])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['weapon' => null, 'armor' => null, 'relic' => 'crown', 'meta' => ['story' => ['ch' => 2, 'phase' => 'seek'], 'found' => ['sunstone'], 'places' => ['1,2'], 'bestiary' => ['Rat' => 4]]])->assertOk()
            ->assertJson(['relic' => 'crown', 'meta' => ['story' => ['ch' => 2, 'phase' => 'seek'], 'found' => ['sunstone']]]);
    }

    public function test_realm_standing_and_bank_survive_a_fall(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $realm = ['rank' => 2, 'standing' => 1200, 'oath' => true, 'guild' => false, 'bank' => 900];
        $state = ['floor' => 3, 'level' => 4, 'xp' => 0, 'gold' => 400, 'hp' => 0, 'max_hp' => 30, 'atk' => 3, 'kills' => 0, 'bag' => []];

        $this->actingAs($user)->postJson('/api/character', $state + ['event' => 'death', 'meta' => ['realm' => $realm, 'blessing' => ['atk' => 0, 'def' => 3, 'turns' => 200, 'name' => 'bear spirit']]])->assertOk()
            ->assertJson(['gold' => 200, 'meta' => ['realm' => $realm]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['event' => 'progress', 'meta' => ['realm' => ['rank' => 9] + $realm]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['event' => 'progress', 'meta' => ['realm' => ['bank' => -5] + $realm]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['event' => 'progress', 'meta' => ['encounters' => 12]])->assertOk()->assertJson(['meta' => ['encounters' => 12]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['event' => 'progress', 'meta' => ['encounters' => -1]])->assertUnprocessable();
    }

    public function test_the_inn_chest_and_deep_record_are_saved_and_checked(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 9, 'xp' => 0, 'gold' => 10, 'hp' => 40, 'max_hp' => 40, 'atk' => 5, 'kills' => 0, 'bag' => []];
        $this->get('/heroes/Ayla')->assertOk()->assertDontSee('Deepest in the Deep');

        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['room' => true, 'stash' => ['longsword', 'crown', 'potion'], 'deepest' => 12]])->assertOk()
            ->assertJson(['meta' => ['room' => true, 'stash' => ['longsword', 'crown', 'potion'], 'deepest' => 12]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['stash' => ['excalibur']]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['stash' => array_fill(0, 51, 'potion')]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['deepest' => 500]])->assertUnprocessable();
        $this->get('/heroes/Ayla')->assertOk()->assertSee('Deepest in the Deep')->assertSee('Floor 12');
    }

    public function test_realm_questline_progress_is_saved_and_checked(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 9, 'xp' => 0, 'gold' => 10, 'hp' => 40, 'max_hp' => 40, 'atk' => 5, 'kills' => 0, 'bag' => []];
        $rq = ['cantons' => ['s' => 5, 'n' => 0], 'league' => ['s' => 1, 'n' => 120]];

        $this->actingAs($user)->postJson('/api/character', $state + ['relic' => 'ledger', 'meta' => ['rq' => $rq, 'found' => ['cantonsbadge', 'ledger']]])->assertOk()
            ->assertJson(['relic' => 'ledger', 'meta' => ['rq' => $rq]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['rq' => ['atlantis' => ['s' => 1, 'n' => 0]]]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['rq' => ['aurum' => ['s' => 9, 'n' => 0]]]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['horse' => true, 'arena' => 12]])->assertOk()->assertJson(['meta' => ['horse' => true, 'arena' => 12]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['arena' => -3]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['ship' => ['x' => 140, 'y' => -62]]])->assertOk()->assertJson(['meta' => ['ship' => ['x' => 140, 'y' => -62]]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['ship' => ['x' => 'far']]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['charts' => ['140,-62', '-3,9'], 'treasures' => 2, 'found' => ['stormpearl']]])->assertOk()->assertJson(['meta' => ['charts' => ['140,-62', '-3,9'], 'treasures' => 2]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['charts' => ['a,b']]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['secrets' => ['295,-96']]])->assertOk()->assertJson(['meta' => ['secrets' => ['295,-96']]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story2' => ['s' => 3], 'rq' => ['tianxia' => ['s' => 2, 'n' => 1]], 'found' => ['jadeseal']]])->assertOk()->assertJson(['meta' => ['story2' => ['s' => 3], 'rq' => ['tianxia' => ['s' => 2, 'n' => 1]]]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story2' => ['s' => 7]]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story2' => ['s' => 2, 'met' => true, 'mem' => ['jadeseal', 'bearcharm'], 'gift' => 'breath']]])->assertOk()->assertJson(['meta' => ['story2' => ['s' => 2, 'met' => true, 'mem' => ['jadeseal', 'bearcharm'], 'gift' => 'breath']]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story2' => ['s' => 2, 'gift' => 'crown']]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story2' => ['s' => 1, 'mem' => ['dawnbreaker']]]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story3' => ['s' => 2], 'found' => ['frostheart']]])->assertOk()->assertJson(['meta' => ['story3' => ['s' => 2]]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story3' => ['s' => 5]]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story4' => ['s' => 1, 'closed' => 3], 'found' => ['riftheart']]])->assertOk()->assertJson(['meta' => ['story4' => ['s' => 1, 'closed' => 3]]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story4' => ['s' => 1, 'extra' => 1]]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story5' => ['s' => 1, 'n' => 4], 'found' => ['founderseal']]])->assertOk()->assertJson(['meta' => ['story5' => ['s' => 1, 'n' => 4]]]);
    }

    public function test_bounties_fish_and_the_rod_are_saved(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 3, 'xp' => 0, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 4, 'kills' => 0];
        $bounty = ['id' => 'bounty:0,0', 'kind' => 'bounty', 'label' => 'Hunt Old Gnasher', 'target' => '0,0', 'need' => 1, 'have' => 0, 'done' => false, 'giver' => 'Captain Orla', 'reward' => 80];

        $this->actingAs($user)->postJson('/api/character', $state + ['bag' => ['fish', 'stew', 'goldcarp'], 'quests' => [$bounty], 'meta' => ['rod' => true]])->assertOk()
            ->assertJson(['bag' => ['fish', 'stew', 'goldcarp'], 'quests' => [['kind' => 'bounty']], 'meta' => ['rod' => true]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['bag' => [], 'quests' => [['kind' => 'heist'] + $bounty]])->assertUnprocessable();
    }

    public function test_groundwork_is_saved_and_checked(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 3, 'xp' => 0, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 4, 'kills' => 0, 'bag' => []];
        $meta = ['terra' => ['23,-1,g', '24,-1,r', '-5,45,b', '30,30,c', '31,30,t'], 'wood' => 4, 'stone' => 2];

        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => $meta])->assertOk()->assertJson(['meta' => $meta]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['terra' => ['23,-1,x']]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['terra' => ['drop table']]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['terra' => array_map(fn ($i) => "$i,0,r", range(1, 1501))]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['wood' => -1]])->assertUnprocessable();
    }

    public function test_the_nemesis_story_six_and_counters_are_saved_and_checked(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'death', 'floor' => 2, 'level' => 9, 'xp' => 0, 'gold' => 300, 'hp' => 0, 'max_hp' => 60, 'atk' => 8, 'kills' => 0, 'bag' => []];
        $meta = ['nemesis' => ['foe' => ['kind' => 'Goblin', 'name' => 'Grisk', 'gold' => 150, 'wins' => 2, 'lvl' => 9], 'slain' => 1],
            'story6' => ['s' => 1, 'slain' => [0, 2]], 'game' => 4, 'fairs' => 2, 'watches' => 1];

        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => $meta])->assertOk()->assertJson(['meta' => $meta, 'gold' => 150]);
        $this->actingAs($user)->postJson('/api/character', ['event' => 'progress'] + $state + ['meta' => ['nemesis' => ['foe' => null, 'slain' => 2]]])->assertOk()->assertJsonPath('meta.nemesis.slain', 2);
        foreach ([['foe' => ['kind' => 'Goblin', 'name' => 'Grisk', 'gold' => -5, 'wins' => 1]], ['foe' => ['kind' => 'Goblin', 'name' => str_repeat('x', 40), 'gold' => 1, 'wins' => 1]], ['foe' => ['kind' => 'Goblin', 'name' => 'Grisk', 'gold' => 1, 'wins' => 0]], ['foe' => ['kind' => 'Goblin', 'name' => 'Grisk', 'gold' => 1, 'wins' => 1, 'evil' => 1]]] as $bad) {
            $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['nemesis' => $bad]])->assertUnprocessable();
        }
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story6' => ['s' => 3]]])->assertUnprocessable();
    }

    public function test_claimed_bounties_and_the_chronicle_are_saved_and_checked(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 5, 'xp' => 0, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 4, 'kills' => 0, 'bag' => []];
        $meta = ['bounties' => ['3,4', '-2,0'], 'chronicle' => [['lv' => 5, 'at' => 'Jinling', 't' => 'Reached level 5.', 'ts' => 1795722575637]]];

        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => $meta])->assertOk()->assertJson(['meta' => $meta]);
        foreach ([['bounties' => ['not a town']], ['bounties' => array_fill(0, 2001, '1,1')], ['chronicle' => [['lv' => 0, 't' => 'x']]],
            ['chronicle' => [['lv' => 1, 't' => str_repeat('x', 201)]]], ['chronicle' => [['lv' => 1, 't' => 'x', 'evil' => 1]]], ['chronicle' => array_fill(0, 81, ['lv' => 1, 't' => 'x'])]] as $bad) {
            $this->actingAs($user)->postJson('/api/character', $state + ['meta' => $bad])->assertUnprocessable();
        }
    }

    public function test_bag_and_chest_upgrades_are_saved_and_a_bigger_chest_fits(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 5, 'xp' => 0, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 4, 'kills' => 0, 'bag' => array_fill(0, 28, 'potion')];
        $meta = ['pack' => 4, 'chest' => 3, 'room' => true, 'stash' => array_fill(0, 50, 'potion')];

        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => $meta])->assertOk()->assertJsonPath('meta.pack', 4)->assertJsonPath('meta.chest', 3);
        foreach ([['pack' => 5], ['chest' => 4], ['pack' => -1], ['stash' => array_fill(0, 51, 'potion')]] as $bad) {
            $this->actingAs($user)->postJson('/api/character', $state + ['meta' => $bad])->assertUnprocessable();
        }
    }

    public function test_story_answers_are_saved_and_checked(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 3, 'xp' => 0, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 4, 'kills' => 0, 'bag' => []];
        $story = ['ch' => 3, 'phase' => 'seek', 'riders' => 2, 'mercy' => 2, 'justice' => 1, 'told' => 3, 'heard' => true];

        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story' => $story]])->assertOk()->assertJson(['meta' => ['story' => $story]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story' => ['mercy' => 99] + $story]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['story' => ['told' => 9] + $story]])->assertUnprocessable();
    }

    public function test_armies_and_razed_camps_are_saved_and_checked(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 3, 'xp' => 0, 'gold' => 10, 'hp' => 30, 'max_hp' => 30, 'atk' => 4, 'kills' => 0, 'bag' => []];
        $war = ['troops' => ['cantons' => 30, 'aurum' => 0, 'kathar' => 0, 'league' => 10],
            'armies' => [['realm' => 'aurum', 'x' => 10, 'y' => 20, 'tx' => 140, 'ty' => -30, 'troops' => 40, 'target' => '1,0', 'mine' => true]],
            'camps' => ['1,0', '-2,-2'], 'routed' => 3];

        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['war' => $war]])->assertOk()->assertJson(['meta' => ['war' => $war]]);
        $bad = $war; $bad['routed'] = -1;
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['war' => $bad]])->assertUnprocessable();
        $bad = $war; $bad['armies'][0]['realm'] = 'orcs';
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['war' => $bad]])->assertUnprocessable();
        $bad = $war; $bad['troops']['atlantis'] = 5;
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['war' => $bad]])->assertUnprocessable();
    }

    public function test_act_two_progress_is_saved_and_checked(): void
    {
        $user = User::factory()->create();
        $user->character()->create(['name' => 'Ayla']);
        $state = ['event' => 'progress', 'floor' => 0, 'level' => 30, 'xp' => 0, 'gold' => 10, 'hp' => 100, 'max_hp' => 100, 'atk' => 9, 'kills' => 0, 'bag' => []];

        $this->actingAs($user)->postJson('/api/character', $state + ['relic' => 'deepheart', 'meta' => ['act2' => ['s' => 3, 'n' => 0, 'told' => true], 'found' => ['deepheart']]])->assertOk()
            ->assertJson(['relic' => 'deepheart', 'meta' => ['act2' => ['s' => 3, 'told' => true]]]);
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['act2' => ['s' => 9]]])->assertUnprocessable();
        $this->actingAs($user)->postJson('/api/character', $state + ['meta' => ['act2' => ['told' => true]]])->assertUnprocessable();
    }
}
