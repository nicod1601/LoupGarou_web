<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Services\GameEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MayorElectionTest extends TestCase
{
    use RefreshDatabase;

    private User $master;

    private Game $game;

    /** @var array<int, GamePlayer> joueurs par numéro (1, 2, 3…) */
    private array $p = [];

    /** Une partie au matin du jour 2 : un loup (n°1) et quatre villageois. */
    private function startOnDayTwo(bool $auto = false): void
    {
        $this->master = User::factory()->create();
        $this->game = Game::create([
            'name' => 'Maire', 'creator_id' => $this->master->id,
            'master_id' => $auto ? null : $this->master->id, 'max_players' => 5, 'auto_master' => $auto,
        ]);
        $this->game->roles()->createMany([['role' => 'loup_garou', 'count' => 1], ['role' => 'villageois', 'count' => 4]]);

        foreach (['loup_garou', 'villageois', 'villageois', 'villageois', 'villageois'] as $i => $role) {
            $this->p[$i + 1] = GamePlayer::create([
                'game_id' => $this->game->id, 'user_id' => User::factory()->create()->id, 'number' => $i + 1, 'role' => $role,
            ]);
        }

        $this->game->forceFill(['status' => Game::STARTED])->save();
        app(GameEngine::class)->begin($this->game);
        $this->game->forceFill(['phase' => GameEngine::PHASE_DAY, 'day_number' => 2])->save();
    }

    private function asMaster(string $route, array $data = [])
    {
        return $this->actingAs($this->master)->post(route($route, $this->game), $data);
    }

    private function play(int $number, array $data)
    {
        return $this->actingAs($this->p[$number]->user)->post(route('games.play', $this->game), $data);
    }

    private function screenOf(User $user): string
    {
        return $this->actingAs($user)->get(route('games.show', $this->game))->getContent();
    }

    private function game(): Game
    {
        return $this->game->fresh()->load('players.user');
    }

    public function test_the_master_cannot_open_the_village_vote_before_the_election(): void
    {
        $this->startOnDayTwo();

        $this->asMaster('games.master.vote')->assertSessionHas('error');

        $this->assertSame('day', $this->game()->phase);
        $this->assertStringContainsString('Ouvrir l&#039;élection du maire', $this->screenOf($this->master));
    }

    public function test_players_run_for_mayor_the_village_votes_and_the_master_validates(): void
    {
        $this->startOnDayTwo();
        $this->asMaster('games.master.election');

        $this->play(2, ['candidate' => '1']);
        $this->play(3, ['candidate' => '1']);
        $this->play(4, ['candidate' => '1']);
        $this->play(4, ['candidate' => '0']);
        $this->assertSame([$this->p[2]->id, $this->p[3]->id], $this->game()->state['mayor_candidates']);

        $this->asMaster('games.master.election.vote');
        $this->play(4, ['target' => $this->p[5]->id])->assertSessionHas('error');
        $this->play(1, ['target' => $this->p[3]->id]);
        $this->play(2, ['target' => $this->p[2]->id]);
        $this->play(4, ['target' => $this->p[2]->id]);

        $this->assertStringContainsString('3 / 5 joueur(s) ont voté', $this->screenOf($this->master));
        $this->asMaster('games.master.mayor', ['player_id' => $this->p[3]->id])->assertSessionHas('error');
        $this->asMaster('games.master.mayor')->assertSessionMissing('error');

        $this->assertSame($this->p[2]->id, $this->game()->state['mayor']);
        $this->assertSame('day', $this->game()->phase);
        $this->asMaster('games.master.vote')->assertSessionMissing('error');
        $this->assertSame('vote', $this->game()->phase);
    }

    public function test_the_master_chooses_between_tied_candidates(): void
    {
        $this->startOnDayTwo();
        $this->asMaster('games.master.election');
        $this->play(2, ['candidate' => '1']);
        $this->play(3, ['candidate' => '1']);
        $this->asMaster('games.master.election.vote');
        $this->play(2, ['target' => $this->p[2]->id]);
        $this->play(3, ['target' => $this->p[3]->id]);

        $this->asMaster('games.master.mayor')->assertSessionHas('error');
        $this->asMaster('games.master.mayor', ['player_id' => $this->p[3]->id])->assertSessionMissing('error');

        $this->assertSame($this->p[3]->id, $this->game()->state['mayor']);
    }

    public function test_only_the_master_can_validate_the_election(): void
    {
        $this->startOnDayTwo();
        $this->asMaster('games.master.election');
        $this->play(2, ['candidate' => '1']);
        $this->asMaster('games.master.election.vote');

        $this->actingAs($this->p[2]->user)->post(route('games.master.mayor', $this->game))->assertForbidden();

        $this->assertSame('mayor', $this->game()->phase);
    }

    public function test_without_a_candidate_the_village_goes_on_without_a_mayor(): void
    {
        $this->startOnDayTwo();
        $this->asMaster('games.master.election');

        $this->asMaster('games.master.election.vote');

        $this->assertSame('day', $this->game()->phase);
        $this->assertNull($this->game()->state['mayor']);
        $this->asMaster('games.master.vote')->assertSessionMissing('error');
    }

    public function test_the_mayors_vote_counts_double_while_he_is_alive(): void
    {
        $this->startOnDayTwo();
        $this->asMaster('games.master.election');
        $this->play(2, ['candidate' => '1']);
        $this->asMaster('games.master.election.vote');
        $this->asMaster('games.master.mayor');
        $this->asMaster('games.master.vote');
        $this->play(2, ['target' => $this->p[1]->id]);
        $this->play(3, ['target' => $this->p[4]->id]);

        $engine = app(GameEngine::class);
        $this->assertSame([$this->p[1]->id => 2, $this->p[4]->id => 1], $engine->voteTally($this->game())->all());

        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[2]->id]);

        $this->assertNull($engine->mayor($this->game()));
        $this->assertSame([$this->p[4]->id => 1], $engine->voteTally($this->game())->all());
    }

    public function test_the_automatic_master_runs_the_whole_election(): void
    {
        $this->startOnDayTwo(auto: true);
        $poll = fn () => $this->actingAs($this->p[1]->user)->getJson(route('games.state', $this->game));

        $poll();
        $this->assertSame('election', $this->game()->phase);
        $this->play(2, ['candidate' => '1']);

        $this->travel(config('loupgarou.auto.election') + 1)->seconds();
        $poll();
        $this->assertSame('mayor', $this->game()->phase);

        $this->travel(config('loupgarou.auto.mayor_vote') + 1)->seconds();
        $poll();
        $this->assertSame('day', $this->game()->phase);
        $this->assertSame($this->p[2]->id, $this->game()->state['mayor']);
    }
}
