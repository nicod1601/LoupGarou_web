<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Services\GameEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableModeTest extends TestCase
{
    use RefreshDatabase;

    private User $master;

    private Game $game;

    /** @var array<int, GamePlayer> joueurs par numéro (1, 2, 3…) */
    private array $p = [];

    /** Partie lancée en mode Table (maître humain), avec exactement ces rôles (joueur n°1, n°2…). */
    private function startTableGame(array $roles, bool $table = true): void
    {
        $this->master = User::factory()->create();
        $this->game = Game::create([
            'name' => 'Table', 'creator_id' => $this->master->id, 'master_id' => $this->master->id,
            'max_players' => count($roles), 'table_mode' => $table,
        ]);

        foreach (array_count_values($roles) as $role => $count) {
            $this->game->roles()->create(['role' => $role, 'count' => $count]);
        }

        foreach ($roles as $i => $role) {
            $this->p[$i + 1] = GamePlayer::create([
                'game_id' => $this->game->id,
                'user_id' => User::factory()->create()->id,
                'number' => $i + 1,
                'role' => $role,
            ]);
        }

        $this->game->forceFill(['status' => Game::STARTED])->save();
        app(GameEngine::class)->begin($this->game);
    }

    private function asMaster(string $route, array $data = [])
    {
        return $this->actingAs($this->master)->post(route($route, $this->game), $data);
    }

    private function play(int $number, array $data)
    {
        return $this->actingAs($this->p[$number]->user)->post(route('games.play', $this->game), $data);
    }

    /** Ce que l'écran de ce joueur (ou du maître, avec 0) affiche maintenant. */
    private function screen(int $number): string
    {
        $user = $number === 0 ? $this->master : $this->p[$number]->user;

        return $this->actingAs($user)->getJson(route('games.state', $this->game))->json('html');
    }

    /** Nuit 1 : Cupidon lie les joueurs n°4 et n°5, puis on arrive à l'étape des amoureux. */
    private function toLoversStep(): void
    {
        $this->asMaster('games.master.night');
        $this->play(2, ['targets' => [$this->p[4]->id, $this->p[5]->id]]);
        $this->asMaster('games.master.next', ['expected' => 0]);
        $this->assertSame('amoureux', app(GameEngine::class)->currentStep($this->game->fresh()));
    }

    public function test_a_table_game_is_created_with_a_human_master(): void
    {
        $creator = User::factory()->create();

        $this->actingAs($creator)->post(route('games.store'), [
            'name' => 'Autour de la table',
            'max_players' => 5,
            'master_id' => $creator->id,
            'table_mode' => '1',
            'roles' => ['loup_garou' => 1, 'voyante' => 1, 'villageois' => 3],
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Game::firstOrFail()->table_mode);
    }

    public function test_table_mode_is_refused_with_the_automatic_master(): void
    {
        $this->actingAs(User::factory()->create())->post(route('games.store'), [
            'name' => 'Autour de la table',
            'max_players' => 5,
            'auto_master' => '1',
            'table_mode' => '1',
            'roles' => ['loup_garou' => 1, 'voyante' => 1, 'villageois' => 3],
        ])->assertSessionHasErrors('table_mode');

        $this->assertDatabaseCount('games', 0);
    }

    public function test_lovers_learn_it_only_once_the_master_has_touched_them(): void
    {
        $this->startTableGame(['loup_garou', 'cupidon', 'villageois', 'villageois', 'villageois']);
        $this->toLoversStep();

        $lover = $this->screen(4);
        $this->assertStringNotContainsString('Tu es amoureux', $lover);
        $this->assertStringNotContainsString('Amoureux de', $lover);
        $this->assertStringContainsString('Ferme les yeux', $lover);

        $master = $this->screen(0);
        $this->assertStringContainsString('À toucher en silence', $master);
        $this->assertStringContainsString('amoureux de n°5 '.$this->p[5]->user->pseudo, $master);
        $this->assertStringContainsString('amoureux de n°4 '.$this->p[4]->user->pseudo, $master);

        // Le maître a touché le n°4 : son téléphone l'écrit sous son rôle, pas encore celui du n°5.
        $this->asMaster('games.master.touched', ['key' => 'lover:'.$this->p[4]->id])->assertSessionHasNoErrors();

        $this->assertStringContainsString('Amoureux de n°5 '.$this->p[5]->user->pseudo, $this->screen(4));
        $this->assertStringNotContainsString('Amoureux de', $this->screen(5));
        $this->assertStringNotContainsString('amoureux de n°5', $this->screen(0));
    }

    public function test_only_the_master_can_mark_a_player_as_touched(): void
    {
        $this->startTableGame(['loup_garou', 'cupidon', 'villageois', 'villageois', 'villageois']);
        $this->toLoversStep();

        $this->actingAs($this->p[4]->user)
            ->post(route('games.master.touched', $this->game), ['key' => 'lover:'.$this->p[4]->id])
            ->assertForbidden();

        $this->asMaster('games.master.touched', ['key' => 'lover:'.$this->p[1]->id])->assertSessionHas('error');
        $this->assertStringNotContainsString('Amoureux de', $this->screen(4));
    }

    public function test_an_infected_player_sleeps_through_the_wolves_until_the_master_touches_him(): void
    {
        $this->startTableGame(['loup_garou', 'voyante', 'villageois', 'villageois', 'villageois']);

        // Il a été infecté la nuit précédente (rôle d'origine : villageois).
        $infected = $this->p[3];
        $infected->setFlag('wolf', true);
        $infected->setFlag('infected', true);
        $infected->save();

        $this->asMaster('games.master.night');
        $this->asMaster('games.master.next', ['expected' => 0]); // voyante
        $this->assertSame('loups', app(GameEngine::class)->currentStep($this->game->fresh()));

        $before = $this->screen(3);
        $this->assertStringNotContainsString('pick-row', $before);
        $this->assertStringNotContainsString('complices', $before);
        $master = $this->screen(0);
        $this->assertStringContainsString('infecté, devient loup-garou', $master);
        // Il n'est pas compté « en attente » : seul le vrai loup n°1 doit encore jouer.
        $this->assertStringContainsString('à toucher', $master);
        $this->assertStringContainsString('(1 en attente)', $master);

        $this->asMaster('games.master.touched', ['key' => 'infected:'.$infected->id]);

        $after = $this->screen(3);
        $this->assertStringContainsString('pick-row', $after);
        $this->assertStringContainsString('Infecté : tu joues maintenant avec les loups-garous.', $after);
    }

    public function test_master_reveals_roles_only_while_holding_the_button(): void
    {
        $this->startTableGame(['loup_garou', 'voyante', 'villageois', 'villageois', 'villageois']);

        $master = $this->screen(0);
        $this->assertStringContainsString('data-reveal-peek', $master);
        $this->assertStringNotContainsString('data-reveal-toggle', $master);
    }

    public function test_lovers_still_see_each_other_on_screen_outside_table_mode(): void
    {
        $this->startTableGame(['loup_garou', 'cupidon', 'villageois', 'villageois', 'villageois'], table: false);
        $this->toLoversStep();

        $this->assertStringContainsString('Tu es amoureux', $this->screen(4));
        $this->assertStringNotContainsString('À toucher en silence', $this->screen(0));
    }

    public function test_players_screens_go_dark_at_night_and_never_ask_to_vibrate(): void
    {
        $this->startTableGame(['loup_garou', 'voyante', 'villageois', 'villageois', 'villageois']);
        $this->asMaster('games.master.night');

        // La voyante est réveillée : elle désigne en touchant un nom, sans vibration ni écran allumé.
        $seer = $this->screen(2);
        $this->assertStringContainsString('data-dim', $seer);
        $this->assertStringContainsString('pick-row', $seer);
        $this->assertStringNotContainsString('data-attention', $seer);

        // Un villageois dort : même écran sombre, avec les lucioles à toucher.
        $sleeper = $this->screen(3);
        $this->assertStringContainsString('data-dim', $sleeper);
        $this->assertStringContainsString('data-fireflies', $sleeper);

        // Le maître garde un écran normal pour lire son texte.
        $this->assertStringNotContainsString('data-dim', $this->screen(0));
    }
}
