<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Services\GameEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $creator;

    private Game $game;

    /** @var array<int, GamePlayer> joueurs par numéro (1, 2, 3…) */
    private array $p = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Des durées fixes : les étapes sans joueur durent 5 s, sans tirage au hasard.
        config(['loupgarou.auto.fake_step' => [5, 5]]);
    }

    /** Partie sans maître humain, lancée, avec exactement ces rôles (joueur n°1, n°2…). */
    private function startAutoGame(array $roles): void
    {
        $this->creator = User::factory()->create();
        $this->game = Game::create([
            'name' => 'Auto', 'creator_id' => $this->creator->id, 'master_id' => null,
            'max_players' => count($roles), 'auto_master' => true,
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

    /** Un écran se rafraîchit : c'est ce qui fait avancer la partie. */
    private function poll(int $number = 1): string
    {
        return $this->actingAs($this->p[$number]->user)->getJson(route('games.state', $this->game))->json('html');
    }

    private function play(int $number, array $data)
    {
        return $this->actingAs($this->p[$number]->user)->post(route('games.play', $this->game), $data);
    }

    private function game(): Game
    {
        return $this->game->fresh()->load('players.user');
    }

    private function step(): ?string
    {
        return app(GameEngine::class)->currentStep($this->game());
    }

    /** Passe l'intro : la première nuit commence. */
    private function toFirstNight(): void
    {
        $this->poll();
        $this->travel(config('loupgarou.auto.intro') + 1)->seconds();
        $this->poll();
    }

    public function test_creator_can_create_a_game_without_master_and_take_the_first_seat(): void
    {
        $creator = User::factory()->create();

        $this->actingAs($creator)->post(route('games.store'), [
            'name' => 'Sans maître',
            'max_players' => 5,
            'auto_master' => '1',
            'creator_plays' => '1',
            'roles' => ['loup_garou' => 1, 'voyante' => 1, 'villageois' => 3],
        ])->assertSessionHasNoErrors();

        $game = Game::firstOrFail();
        $this->assertTrue($game->auto_master);
        $this->assertNull($game->master_id);
        $this->assertSame($creator->id, $game->players()->sole()->user_id);
        $this->assertSame(1, $game->players()->sole()->number);
        $this->assertTrue($game->isHost($creator));
    }

    public function test_roles_played_by_voice_are_refused_without_a_human_master(): void
    {
        $this->actingAs(User::factory()->create())->post(route('games.store'), [
            'name' => 'Sans maître',
            'max_players' => 5,
            'auto_master' => '1',
            'roles' => ['loup_garou' => 1, 'petite_fille' => 1, 'villageois' => 3],
        ])->assertSessionHasErrors('roles');

        $this->assertSame(0, Game::count());
    }

    public function test_the_creator_hosts_the_game_but_nobody_can_drive_it_by_hand(): void
    {
        $this->startAutoGame(['loup_garou', 'voyante', 'villageois', 'villageois']);

        $this->actingAs($this->creator)->post(route('games.master.night', $this->game))->assertForbidden();

        $this->actingAs($this->creator)->post(route('games.master.end', $this->game));
        $this->assertTrue($this->game()->isEnded());
    }

    public function test_night_steps_follow_the_composition_and_end_when_everyone_has_played(): void
    {
        $this->startAutoGame(['loup_garou', 'voyante', 'villageois', 'villageois', 'villageois']);

        $this->poll();
        $this->assertSame('intro', $this->game()->phase);

        $this->travel(config('loupgarou.auto.intro') + 1)->seconds();
        $this->poll();
        $this->assertSame('voyante', $this->step());

        // Les dormeurs attrapent des lucioles ; la voyante a son choix à faire et un compte à rebours.
        $sleeper = $this->poll(3);
        $this->assertStringContainsString('data-fireflies', $sleeper);
        $this->assertStringNotContainsString('Temps pour jouer', $sleeper);
        $this->assertStringContainsString('Temps pour jouer', $this->poll(2));

        $this->play(2, ['target' => $this->p[1]->id]);

        // Même quand tout le monde a joué, l'étape dure un minimum (sinon on devinerait les rôles absents).
        $this->poll();
        $this->assertSame('voyante', $this->step());
        $this->travel(6)->seconds();
        $this->poll();
        $this->assertSame('loups', $this->step());

        $this->play(1, ['target' => $this->p[3]->id]);
        $this->travel(6)->seconds();
        $this->poll();

        $game = $this->game();
        $this->assertSame('day', $game->phase);
        $this->assertFalse($this->p[3]->fresh()->is_alive);
        $this->assertStringContainsString('Temps de débat', $this->poll(2));
    }

    public function test_a_step_ends_on_its_own_when_the_player_does_not_answer(): void
    {
        $this->startAutoGame(['loup_garou', 'voyante', 'villageois', 'villageois', 'villageois']);
        $this->toFirstNight();
        $this->assertSame('voyante', $this->step());

        $this->travel(config('loupgarou.auto.step_timeout') - 2)->seconds();
        $this->poll();
        $this->assertSame('voyante', $this->step());

        $this->travel(3)->seconds();
        $this->poll();
        $this->assertSame('loups', $this->step());
    }

    public function test_a_step_whose_role_is_dead_still_lasts_a_while(): void
    {
        $this->startAutoGame(['loup_garou', 'voyante', 'villageois', 'villageois', 'villageois']);
        $this->p[2]->update(['is_alive' => false]);
        $this->toFirstNight();

        $this->assertSame('voyante', $this->step());
        $this->travel(6)->seconds();
        $this->poll();
        $this->assertSame('loups', $this->step());
    }

    public function test_an_optional_step_can_be_passed(): void
    {
        $this->startAutoGame(['loup_garou', 'corbeau', 'villageois', 'villageois', 'villageois']);
        $this->toFirstNight();

        $this->play(1, ['target' => $this->p[3]->id]);
        $this->travel(6)->seconds();
        $this->poll();
        $this->assertSame('corbeau', $this->step());
        $this->assertStringContainsString('Ne rien faire', $this->poll(2));

        $this->play(2, ['pass' => '1'])->assertSessionHasNoErrors();
        $this->travel(6)->seconds();
        $this->poll();

        $this->assertSame('day', $this->game()->phase);
        $this->assertNull(app(GameEngine::class)->get($this->game(), 'raven_target'));
    }

    /** Mène la partie jusqu'au vote du jour 1 (les loups tuent le joueur n°5). */
    private function toFirstVote(): void
    {
        $this->toFirstNight();
        foreach ($this->p as $number => $player) {
            if ($player->role === 'loup_garou') {
                $this->play($number, ['target' => $this->p[5]->id]);
            }
        }
        $this->travel(6)->seconds();
        $this->poll();
        $this->assertSame('day', $this->game()->phase);

        $this->travel(config('loupgarou.auto.debate') + 1)->seconds();
        $this->poll();
        $this->assertSame('vote', $this->game()->phase);
    }

    public function test_the_vote_closes_shortly_after_everyone_has_voted(): void
    {
        $this->startAutoGame(['loup_garou', 'villageois', 'villageois', 'villageois', 'villageois']);
        $this->toFirstVote();

        foreach ([1, 2, 3, 4] as $voter) {
            $this->play($voter, ['target' => $voter === 1 ? $this->p[2]->id : $this->p[1]->id]);
        }

        $this->poll();
        $this->assertSame('vote', $this->game()->phase);

        $this->travel(config('loupgarou.auto.vote_grace') + 1)->seconds();
        $this->poll();

        $game = $this->game();
        $this->assertTrue($game->isEnded());
        $this->assertSame('village', $game->winner);
    }

    public function test_a_tie_is_settled_by_rock_paper_scissors(): void
    {
        $this->startAutoGame(['loup_garou', 'loup_garou', 'villageois', 'villageois', 'villageois', 'villageois']);
        $this->toFirstVote();

        // 1 et 3 à égalité (2 voix chacun).
        $this->play(1, ['target' => $this->p[3]->id]);
        $this->play(2, ['target' => $this->p[3]->id]);
        $this->play(3, ['target' => $this->p[1]->id]);
        $this->play(4, ['target' => $this->p[1]->id]);
        $this->travel(config('loupgarou.auto.vote') + 1)->seconds();
        $this->poll();
        $this->assertSame('tie', $this->game()->phase);

        $this->assertStringContainsString('Pierre, feuille, ciseaux', $this->poll(1));
        $this->assertStringNotContainsString('name="rps"', $this->poll(4));
        $this->play(4, ['rps' => 'pierre'])->assertSessionHas('error');

        // Même signe : on rejoue.
        $this->play(1, ['rps' => 'pierre']);
        $this->play(3, ['rps' => 'pierre']);
        $this->poll();
        $this->assertSame('tie', $this->game()->phase);
        $this->assertSame(2, app(GameEngine::class)->get($this->game(), 'auto.duel.round'));

        // La pierre bat les ciseaux : le joueur n°3 est éliminé.
        $this->play(1, ['rps' => 'pierre']);
        $this->play(3, ['rps' => 'ciseaux']);
        $this->poll();

        $this->assertFalse($this->p[3]->fresh()->is_alive);
        $this->assertTrue($this->p[1]->fresh()->is_alive);
        $this->assertNotSame('tie', $this->game()->phase);
    }

    public function test_a_game_with_a_human_master_never_moves_on_its_own(): void
    {
        $master = User::factory()->create();
        $game = Game::create(['name' => 'X', 'creator_id' => $master->id, 'master_id' => $master->id, 'max_players' => 4]);
        $game->forceFill(['status' => Game::STARTED])->save();
        app(GameEngine::class)->begin($game);

        $this->travel(1)->hours();
        $this->actingAs($master)->getJson(route('games.state', $game))->assertOk();

        $this->assertSame('intro', $game->fresh()->phase);
    }
}
