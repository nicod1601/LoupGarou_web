<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Services\GameEngine;
use App\Services\GameLauncher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $master;

    private Game $game;

    /** @var array<int, GamePlayer> joueurs par numéro */
    private array $p = [];

    /** Partie lancée avec exactement ces rôles, dans l'ordre des numéros. */
    private function startGame(array $roles, array $attributes = []): void
    {
        $this->master = User::factory()->create();
        $this->game = Game::create($attributes + [
            'name' => 'Test', 'creator_id' => $this->master->id, 'master_id' => $this->master->id, 'max_players' => count($roles),
        ]);
        foreach (array_count_values($roles) as $role => $count) {
            $this->game->roles()->create(['role' => $role, 'count' => $count]);
        }
        foreach ($roles as $i => $role) {
            $this->p[$i + 1] = GamePlayer::create([
                'game_id' => $this->game->id, 'user_id' => User::factory()->create()->id, 'number' => $i + 1, 'role' => $role,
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

    private function screen(int $number): string
    {
        return $this->actingAs($this->p[$number]->user)->getJson(route('games.state', $this->game))->json('html');
    }

    private function step(): ?string
    {
        return app(GameEngine::class)->currentStep($this->game->fresh());
    }

    private function ids(int ...$numbers): array
    {
        return array_map(fn (int $n) => $this->p[$n]->id, $numbers);
    }

    private function setLovers(int $a, int $b): void
    {
        $game = $this->game->fresh();
        app(GameEngine::class)->set($game, 'lovers', $this->ids($a, $b));
        $game->save();
    }

    public function test_the_role_of_a_dead_player_stays_hidden_by_default(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois']);

        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[2]->id]);

        $html = $this->screen(3);
        $this->assertStringContainsString('est mort(e)', $html);
        $this->assertStringNotContainsString('Voyante', $html);
    }

    public function test_the_role_of_a_dead_player_is_shown_when_the_game_allows_it(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois'], ['reveal_dead_roles' => true]);

        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[2]->id]);

        $this->assertStringContainsString('Voyante', $this->screen(3));
    }

    public function test_two_lovers_of_the_same_camp_win_as_a_couple_when_they_are_the_last_two(): void
    {
        $this->startGame(['villageois', 'villageois', 'loup_garou']);
        $this->setLovers(1, 2);

        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[3]->id]);

        $this->assertSame('amoureux', $this->game->fresh()->winner);
    }

    public function test_a_mixed_couple_does_not_win_with_the_village(): void
    {
        $this->startGame(['loup_garou', 'villageois', 'villageois', 'villageois']);
        $this->setLovers(1, 2);

        // Le loup meurt, son amoureux le suit : le village gagne, mais pas le villageois amoureux.
        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[1]->id]);

        $game = $this->game->fresh()->load('players.user');
        $engine = app(GameEngine::class);
        $this->assertSame('village', $game->winner);
        $this->assertFalse($engine->isWinner($game, $game->players->firstWhere('number', 2)));
        $this->assertTrue($engine->isWinner($game, $game->players->firstWhere('number', 3)));
    }

    public function test_a_lover_cannot_attack_or_vote_against_the_partner(): void
    {
        $this->startGame(['loup_garou', 'villageois', 'villageois', 'villageois']);
        $this->setLovers(1, 2);

        $this->asMaster('games.master.night');
        $this->play(1, ['target' => $this->p[2]->id])->assertSessionHas('error');
        $this->play(1, ['target' => $this->p[3]->id])->assertSessionMissing('error');
        $this->asMaster('games.master.next');
        $this->asMaster('games.master.vote');

        $this->play(2, ['target' => $this->p[1]->id])->assertSessionHas('error');
    }

    public function test_the_fox_picks_three_players_and_keeps_the_power_when_one_is_a_wolf(): void
    {
        $this->startGame(['renard', 'loup_garou', 'villageois', 'villageois', 'villageois']);
        $this->asMaster('games.master.night');

        $this->play(1, ['targets' => $this->ids(3, 4)])->assertSessionHas('error');
        $this->play(1, ['targets' => $this->ids(2, 3, 4)])->assertSessionMissing('error');
        $this->assertStringContainsString('Il y a au moins un loup-garou parmi ces trois joueurs', $this->screen(1));
        $this->asMaster('games.master.next');

        $this->assertFalse($this->game->fresh()->state['fox_lost']);
    }

    public function test_the_fox_loses_the_power_when_none_of_the_three_is_a_wolf(): void
    {
        // Le loup est voisin d'un joueur choisi, mais ne fait pas partie des trois.
        $this->startGame(['renard', 'loup_garou', 'villageois', 'villageois', 'villageois']);
        $this->asMaster('games.master.night');

        $this->play(1, ['targets' => $this->ids(3, 4, 5)]);
        $this->asMaster('games.master.next');

        $this->assertTrue($this->game->fresh()->state['fox_lost']);
    }

    public function test_the_comedian_plays_one_of_the_three_cards_and_then_discards_it(): void
    {
        $this->startGame(['comedien', 'loup_garou', 'villageois', 'villageois', 'villageois'], [
            'comedian_cards' => ['voyante', 'salvateur', 'corbeau'],
        ]);
        $this->asMaster('games.master.night');
        $this->assertSame('comedien', $this->step());

        $this->play(1, ['card' => 'sorciere'])->assertSessionHas('error');
        $this->play(1, ['card' => 'voyante'])->assertSessionMissing('error');
        $this->asMaster('games.master.next');

        $this->assertSame('salvateur', $this->step());
        $this->play(1, ['target' => $this->p[3]->id])->assertSessionHas('error'); // pas la carte choisie
        $this->asMaster('games.master.next');

        $this->assertSame('voyante', $this->step());
        $this->play(1, ['target' => $this->p[2]->id])->assertSessionMissing('error');
        $this->assertStringContainsString('est Loup-garou', $this->screen(1));
        $this->assertSame(['salvateur', 'corbeau'], $this->game->fresh()->state['comedian_cards']);
    }

    public function test_comedian_cards_never_include_a_role_already_dealt(): void
    {
        $master = User::factory()->create();
        $game = Game::create([
            'name' => 'Cartes', 'creator_id' => $master->id, 'master_id' => $master->id, 'max_players' => 4,
            'comedian_cards' => ['voyante'],
        ]);
        $game->roles()->createMany(array_map(fn (string $role) => ['role' => $role, 'count' => 1], ['comedien', 'loup_garou', 'voyante', 'villageois']));
        User::factory(4)->create()->each(fn (User $u, int $i) => GamePlayer::create(['game_id' => $game->id, 'user_id' => $u->id, 'number' => $i + 1]));

        $this->assertNull(app(GameLauncher::class)->launch($game));

        $cards = $game->fresh()->state['comedian_cards'];
        $this->assertCount(3, $cards);
        $this->assertNotContains('voyante', $cards);
    }

    public function test_a_dead_hunter_shoots_before_the_wolves_are_declared_winners(): void
    {
        $this->startGame(['loup_garou', 'chasseur', 'villageois']);
        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[3]->id]);

        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[2]->id]);
        $this->assertSame('hunter', $this->game->fresh()->phase);

        $this->play(2, ['target' => $this->p[1]->id]);
        $this->assertSame('personne', $this->game->fresh()->winner);
    }

    public function test_a_hunter_revived_before_shooting_no_longer_shoots(): void
    {
        $this->startGame(['loup_garou', 'chasseur', 'villageois', 'villageois']);
        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[2]->id]);

        $this->asMaster('games.master.revive', ['player_id' => $this->p[2]->id]);

        $this->assertSame('intro', $this->game->fresh()->phase);
        $this->assertSame([], $this->game->fresh()->state['pending_hunters']);
    }

    public function test_the_hunter_loses_the_shot_once_the_village_lost_its_powers(): void
    {
        $this->startGame(['loup_garou', 'chasseur', 'ancien', 'villageois', 'villageois']);
        $this->asMaster('games.master.night');
        $this->asMaster('games.master.next');
        $this->asMaster('games.master.vote');
        $this->play(1, ['target' => $this->p[3]->id]);
        $this->asMaster('games.master.close');

        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[2]->id]);

        $this->assertSame('dusk', $this->game->fresh()->phase);
    }
}
