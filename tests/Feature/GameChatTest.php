<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Services\GameEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameChatTest extends TestCase
{
    use RefreshDatabase;

    private User $master;

    private Game $game;

    /** @var array<int, GamePlayer> joueurs par numéro */
    private array $p = [];

    /** Partie lancée, de jour : loup (1), deux sœurs (2, 3), villageois (4), sorcière (5). */
    private function startGame(array $attributes = []): void
    {
        $this->master = User::factory()->create();
        $this->game = Game::create([
            'name' => 'Tchat', 'creator_id' => $this->master->id, 'master_id' => $this->master->id, 'max_players' => 5,
        ] + $attributes);

        foreach (['loup_garou', 'soeurs', 'soeurs', 'villageois', 'sorciere'] as $i => $role) {
            $this->p[$i + 1] = GamePlayer::create([
                'game_id' => $this->game->id, 'user_id' => User::factory()->create()->id, 'number' => $i + 1, 'role' => $role,
            ]);
        }

        $this->game->forceFill(['status' => Game::STARTED, 'phase' => GameEngine::PHASE_DAY, 'day_number' => 1])->save();
    }

    private function say(User $user, string $channel, string $body)
    {
        return $this->actingAs($user)->postJson(route('games.chat.store', $this->game), ['channel' => $channel, 'body' => $body]);
    }

    private function channelsOf(User $user): array
    {
        return collect($this->actingAs($user)->getJson(route('games.chat', $this->game))->json('channels'))->pluck('key')->all();
    }

    private function night(): void
    {
        $this->game->forceFill(['phase' => GameEngine::PHASE_NIGHT])->save();
    }

    public function test_chaque_joueur_ne_voit_que_ses_salons(): void
    {
        $this->startGame();

        $this->assertSame(['village', 'loups'], $this->channelsOf($this->p[1]->user));
        $this->assertSame(['village', 'soeurs'], $this->channelsOf($this->p[2]->user));
        $this->assertSame(['village'], $this->channelsOf($this->p[5]->user));
        $this->assertSame(['village', 'loups', 'soeurs'], $this->channelsOf($this->master));
    }

    public function test_les_messages_ne_circulent_que_dans_leur_salon(): void
    {
        $this->startGame();

        $this->say($this->p[2]->user, 'soeurs', 'Coucou ma sœur')->assertOk();
        $this->say($this->p[1]->user, 'loups', 'Qui on mange ?')->assertOk();
        $this->say($this->p[4]->user, 'village', 'Bonjour')->assertOk();

        $bodies = fn (User $u) => collect($this->actingAs($u)->getJson(route('games.chat', $this->game))->json('messages'))->pluck('body')->all();

        $this->assertSame(['Coucou ma sœur', 'Bonjour'], $bodies($this->p[3]->user));
        $this->assertSame(['Bonjour'], $bodies($this->p[5]->user));
        $this->assertCount(3, $bodies($this->master));
    }

    public function test_un_salon_prive_refuse_les_autres(): void
    {
        $this->startGame();

        $this->say($this->p[5]->user, 'loups', 'Je triche')->assertStatus(422);
        $this->say($this->p[1]->user, 'soeurs', 'Je triche')->assertStatus(422);
        $this->assertDatabaseCount('game_messages', 0);
    }

    public function test_la_nuit_seuls_les_loups_ecrivent(): void
    {
        $this->startGame();
        $this->night();

        $this->say($this->p[4]->user, 'village', 'Bonsoir')->assertStatus(422);
        $this->say($this->p[2]->user, 'soeurs', 'Psst')->assertStatus(422);
        $this->say($this->master, 'village', 'Silence')->assertStatus(422);
        $this->say($this->p[1]->user, 'loups', 'On y va')->assertOk();

        $channels = $this->actingAs($this->p[4]->user)->getJson(route('games.chat', $this->game))->json('channels');
        $this->assertNotNull($channels[0]['locked']);
    }

    public function test_les_amoureux_n_ont_leur_salon_que_de_jour(): void
    {
        $this->startGame();
        app(GameEngine::class)->set($this->game, 'lovers', [$this->p[4]->id, $this->p[5]->id]);
        $this->game->save();

        $this->assertSame(['village', 'amoureux'], $this->channelsOf($this->p[4]->user));
        $this->say($this->p[5]->user, 'amoureux', 'Mon amour')->assertOk();

        $this->night();
        $this->assertSame(['village'], $this->channelsOf($this->p[4]->user));
    }

    public function test_un_mort_lit_sans_ecrire(): void
    {
        $this->startGame();
        $this->p[4]->forceFill(['is_alive' => false])->save();

        $this->say($this->p[4]->user, 'village', 'Je parle encore')->assertStatus(422);
        $this->assertSame(['village'], $this->channelsOf($this->p[4]->user));
    }

    public function test_un_etranger_n_a_pas_acces(): void
    {
        $this->startGame();
        $stranger = User::factory()->create();

        $this->assertFalse($this->actingAs($stranger)->getJson(route('games.chat', $this->game))->json('enabled'));
        $this->say($stranger, 'village', 'Coucou')->assertStatus(422);
    }

    public function test_pas_de_tchat_en_mode_table(): void
    {
        $this->startGame(['table_mode' => true]);

        $this->assertFalse($this->actingAs($this->master)->getJson(route('games.chat', $this->game))->json('enabled'));
        $this->say($this->p[4]->user, 'village', 'Coucou')->assertStatus(422);
    }

    public function test_le_message_est_nettoye_et_limite(): void
    {
        $this->startGame();

        $this->say($this->p[4]->user, 'village', '   ')->assertStatus(422);
        $this->say($this->p[4]->user, 'village', str_repeat('a', 301))->assertStatus(422);
        $this->say($this->p[4]->user, 'village', "ligne1\nligne2")->assertOk();

        $this->assertDatabaseHas('game_messages', ['body' => 'ligne1 ligne2']);
    }

    public function test_le_village_reste_ouvert_apres_la_partie(): void
    {
        $this->startGame();
        $this->p[4]->forceFill(['is_alive' => false])->save();
        $this->game->forceFill(['status' => Game::ENDED])->save();

        $this->say($this->p[4]->user, 'village', 'Bien joué')->assertOk();
        $this->say($this->p[2]->user, 'soeurs', 'Fini')->assertStatus(422);
    }
}
