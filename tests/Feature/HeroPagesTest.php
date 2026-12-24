<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeroPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_public_glossaries_are_served_to_everyone(): void
    {
        $this->get('/world/towns')->assertOk()->assertSee('Towns of the realms')->assertSee('js/script.js')->assertSee("mode: 'glossary'", false);
        $this->get('/world/characters')->assertOk()->assertSee('Characters of the realms')->assertSee('"characters"', false);
        $this->get('/')->assertOk()->assertSee('/world/towns');
        $this->get('/world/items')->assertOk()->assertSee('Items of the realms')->assertSee('id="weapon-longsword"', false)->assertSee('Gold per point')->assertSee('id="detail"', false)->assertSee('towns?q=smithing')->assertSee('Royal greatsword')->assertSee('Cleaving')->assertSee('Fangblade')->assertSee('Spider Queen')->assertSee('Seal of the Jade Throne')->assertSee('Golden carp')->assertSee('A treasure chart')->assertSee('The Spice Bazaar of spices towns')->assertSee('Whetstone');
        $this->get('/')->assertOk()->assertSee('/world/items');
    }

    public function test_a_player_can_download_their_data_and_delete_their_account(): void
    {
        $u = \App\Models\User::factory()->create(['email' => 'me@example.com']);
        $u->character()->create(['name' => 'Wren', 'class' => 'ranger']);
        $this->get('/privacy')->assertOk()->assertSee('download everything');

        $this->actingAs($u)->get('/account/export')->assertOk()->assertHeader('Content-Disposition')
            ->assertJsonPath('account.email', 'me@example.com')->assertJsonPath('hero.name', 'Wren')->assertJsonMissingPath('account.password');

        $this->actingAs($u)->delete('/account', ['confirm' => 'wrong'])->assertSessionHasErrors('confirm');
        $this->assertDatabaseHas('users', ['id' => $u->id]);
        $this->actingAs($u)->delete('/account', ['confirm' => 'wren'])->assertRedirect('/');
        $this->assertDatabaseMissing('users', ['id' => $u->id]);
        $this->assertDatabaseMissing('characters', ['name' => 'Wren']);
        $this->assertGuest();
    }
}
