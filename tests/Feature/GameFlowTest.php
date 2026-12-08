<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameEvent;
use App\Models\GamePlayer;
use App\Models\User;
use App\Services\GameEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $master;

    private Game $game;

    /** @var array<int, GamePlayer> joueurs par numéro (1, 2, 3…) */
    private array $p = [];

    /** Crée une partie déjà lancée avec exactement ces rôles, dans cet ordre (joueur n°1, n°2…). */
    private function startGame(array $roles): void
    {
        $this->master = User::factory()->create();
        $this->game = Game::create([
            'name' => 'Test', 'creator_id' => $this->master->id, 'master_id' => $this->master->id, 'max_players' => count($roles),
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

    private function fresh(): Game
    {
        return $this->game->fresh()->load('players.user');
    }

    private function asMaster(string $route, array $data = [])
    {
        return $this->actingAs($this->master)->post(route($route, $this->game), $data);
    }

    private function play(int $number, array $data)
    {
        return $this->actingAs($this->p[$number]->user)->post(route('games.play', $this->game), $data);
    }

    private function step(): ?string
    {
        return app(GameEngine::class)->currentStep($this->fresh());
    }

    private function alive(int $number): bool
    {
        return $this->p[$number]->fresh()->is_alive;
    }

    public function test_a_role_eliminated_during_the_night_is_not_called(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'sorciere', 'villageois', 'villageois']);
        $this->asMaster('games.master.night');
        $this->assertSame('voyante', $this->step());

        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[3]->id]);
        $this->asMaster('games.master.next');
        $this->assertSame('loups', $this->step());
        $this->asMaster('games.master.next');

        $this->assertSame('day', $this->fresh()->phase);
    }

    public function test_starting_a_game_puts_the_master_in_charge(): void
    {
        $master = User::factory()->create();
        $game = Game::create(['name' => 'X', 'creator_id' => $master->id, 'master_id' => $master->id, 'max_players' => 4]);
        $game->roles()->createMany([['role' => 'loup_garou', 'count' => 1], ['role' => 'villageois', 'count' => 3]]);
        User::factory(4)->create()->each(fn ($u, $i) => GamePlayer::create(['game_id' => $game->id, 'user_id' => $u->id, 'number' => $i + 1]));

        $this->actingAs($master)->post(route('games.start', $game));

        $game->refresh();
        $this->assertSame('intro', $game->phase);
        $this->assertSame(0, $game->day_number);
    }

    public function test_night_wakes_roles_in_order_and_hides_it_from_other_players(): void
    {
        $this->startGame(['loup_garou', 'loup_garou', 'voyante', 'sorciere', 'cupidon', 'villageois', 'villageois', 'villageois']);

        $this->asMaster('games.master.night')->assertRedirect();
        $this->assertSame('cupidon', $this->step());

        // Pendant l'étape de Cupidon, un villageois voit seulement « c'est la nuit ».
        $html = $this->actingAs($this->p[6]->user)->get(route('games.show', $this->game))->getContent();
        $this->assertStringContainsString('C&#039;est la nuit', $html);
        $this->assertStringNotContainsString('Choisis les deux amoureux', $html);

        // Cupidon voit son choix ; un autre joueur ne peut pas jouer à sa place.
        $html = $this->actingAs($this->p[5]->user)->get(route('games.show', $this->game))->getContent();
        $this->assertStringContainsString('Choisis les deux amoureux', $html);

        $this->play(6, ['targets' => [$this->p[1]->id, $this->p[2]->id]])->assertSessionHas('error');
        $this->assertDatabaseCount('game_actions', 0);

        $this->play(5, ['targets' => [$this->p[6]->id, $this->p[7]->id]])->assertSessionMissing('error');
        $this->asMaster('games.master.next', ['expected' => 0]);

        $this->assertSame('amoureux', $this->step());
        $html = $this->actingAs($this->p[6]->user)->get(route('games.show', $this->game))->getContent();
        $this->assertStringContainsString('Tu es amoureux', $html);
        $this->asMaster('games.master.next');

        $this->assertSame('voyante', $this->step());
        $this->play(3, ['target' => $this->p[1]->id]);
        $html = $this->actingAs($this->p[3]->user)->get(route('games.show', $this->game))->getContent();
        $this->assertStringContainsString('Loup-garou', $html); // la vision de la voyante
        $this->asMaster('games.master.next');

        $this->assertSame('loups', $this->step());
        // Seuls les loups peuvent voter, et pas sur un loup.
        $this->play(3, ['target' => $this->p[8]->id])->assertSessionHas('error');
        $this->play(1, ['target' => $this->p[2]->id])->assertSessionHas('error');
        $this->play(1, ['target' => $this->p[8]->id])->assertSessionMissing('error');
        $this->play(2, ['target' => $this->p[8]->id]);
        $this->asMaster('games.master.next');

        $this->assertSame('sorciere', $this->step());
        $html = $this->actingAs($this->p[4]->user)->get(route('games.show', $this->game))->getContent();
        $this->assertStringContainsString('Sauver', $html);
        $this->assertStringContainsString($this->p[8]->user->pseudo, $html);

        // La sorcière sauve la victime : personne ne meurt.
        $this->play(4, ['heal' => $this->p[8]->id, 'poison' => '']);
        $this->asMaster('games.master.next');

        $game = $this->fresh();
        $this->assertSame('day', $game->phase);
        $this->assertTrue($this->alive(8));
        $this->assertSame(['life' => false, 'death' => true], $game->state['witch']);
    }

    public function test_wolves_kill_and_lovers_die_together_then_vote_and_win(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'cupidon', 'villageois', 'villageois']);

        // Nuit 1 : Cupidon lie la voyante et le villageois n°4, les loups mangent la voyante.
        $this->asMaster('games.master.night');
        $this->play(3, ['targets' => [$this->p[2]->id, $this->p[4]->id]]);
        $this->asMaster('games.master.next');   // cupidon
        $this->asMaster('games.master.next');   // amoureux
        $this->asMaster('games.master.next');   // voyante (n'a pas joué)
        $this->play(1, ['target' => $this->p[2]->id]);
        $this->asMaster('games.master.next');   // loups

        $this->assertSame('day', $this->fresh()->phase);
        $this->assertFalse($this->alive(2));
        $this->assertFalse($this->alive(4), 'Son amoureux meurt de chagrin.');

        // Les morts sont annoncés à tous.
        $html = $this->actingAs($this->p[1]->user)->get(route('games.show', $this->game))->getContent();
        $this->assertStringContainsString('est mort(e)', $html);

        // Vote : le village élimine un villageois.
        $this->asMaster('games.master.vote');
        $this->assertSame('vote', $this->fresh()->phase);
        $this->play(1, ['target' => $this->p[5]->id]);
        $this->play(3, ['target' => $this->p[1]->id]);
        $this->play(2, ['target' => $this->p[1]->id])->assertSessionHas('error'); // un mort ne vote pas
        $this->play(5, ['target' => $this->p[1]->id]);
        $this->asMaster('games.master.close');

        $game = $this->fresh();
        $this->assertFalse($this->alive(1));
        $this->assertSame('ended', $game->phase);
        $this->assertSame('village', $game->winner);
        $this->assertTrue($game->isEnded());
    }

    public function test_wolves_win_when_only_wolves_remain(): void
    {
        $this->startGame(['loup_garou', 'villageois', 'villageois']);

        $this->asMaster('games.master.night');
        $this->play(1, ['target' => $this->p[2]->id]);
        $this->asMaster('games.master.next');
        $this->assertSame('day', $this->fresh()->phase);

        $this->asMaster('games.master.vote');
        $this->play(1, ['target' => $this->p[3]->id]);
        $this->play(3, ['target' => $this->p[3]->id])->assertSessionHas('error'); // pas de vote sur soi-même
        $this->play(3, ['target' => $this->p[1]->id]);
        $this->asMaster('games.master.close');

        // Égalité 1-1 sans bouc émissaire : le maître tranche.
        $this->assertSame('tie', $this->fresh()->phase);
        $this->asMaster('games.master.tie', ['player_id' => $this->p[3]->id]);

        $game = $this->fresh();
        $this->assertSame('ended', $game->phase);
        $this->assertSame('loups', $game->winner);
    }

    public function test_hunter_shoots_when_he_dies(): void
    {
        $this->startGame(['loup_garou', 'chasseur', 'villageois', 'villageois', 'villageois']);

        $this->asMaster('games.master.night');
        $this->play(1, ['target' => $this->p[2]->id]);
        $this->asMaster('games.master.next');

        $this->assertSame('hunter', $this->fresh()->phase);

        // Seul le chasseur peut tirer.
        $this->play(3, ['target' => $this->p[1]->id])->assertSessionHas('error');
        $html = $this->actingAs($this->p[2]->user)->get(route('games.show', $this->game))->getContent();
        $this->assertStringContainsString('Dernière balle', $html);

        $this->play(2, ['target' => $this->p[1]->id])->assertSessionMissing('error');

        $game = $this->fresh();
        $this->assertFalse($this->alive(1));
        $this->assertSame('village', $game->winner);
    }

    public function test_savior_protects_and_ancient_survives_first_attack(): void
    {
        $this->startGame(['loup_garou', 'salvateur', 'ancien', 'villageois', 'villageois']);

        $this->asMaster('games.master.night');
        $this->assertSame('salvateur', $this->step());
        $this->play(2, ['target' => $this->p[4]->id]);
        $this->asMaster('games.master.next');
        $this->play(1, ['target' => $this->p[4]->id]);   // les loups visent le protégé
        $this->asMaster('games.master.next');
        $this->assertTrue($this->alive(4));

        // Nuit 2 : il ne peut pas protéger deux fois le même joueur ; l'ancien survit à une attaque.
        $this->asMaster('games.master.vote');
        $this->asMaster('games.master.close');   // personne n'a voté
        $this->asMaster('games.master.night');
        $this->play(2, ['target' => $this->p[4]->id])->assertSessionHas('error');
        $this->play(2, ['target' => $this->p[5]->id]);
        $this->asMaster('games.master.next');
        $this->play(1, ['target' => $this->p[3]->id]);
        $this->asMaster('games.master.next');

        $this->assertTrue($this->alive(3), "L'ancien survit à la première attaque.");
    }

    public function test_only_the_master_can_drive_the_game(): void
    {
        $this->startGame(['loup_garou', 'villageois', 'villageois']);

        $this->actingAs($this->p[2]->user)->post(route('games.master.night', $this->game))->assertForbidden();
        $this->actingAs($this->p[2]->user)->post(route('games.master.eliminate', $this->game), ['player_id' => $this->p[1]->id])->assertForbidden();
        $this->assertSame('intro', $this->fresh()->phase);
    }

    public function test_master_double_click_does_not_skip_a_step(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois']);

        $this->asMaster('games.master.night');
        $this->assertSame('voyante', $this->step());

        $this->asMaster('games.master.next', ['expected' => 0]);
        $this->asMaster('games.master.next', ['expected' => 0])->assertSessionHas('error');

        $this->assertSame('loups', $this->step());
    }

    public function test_master_can_force_wolves_victim_and_eliminate_manually(): void
    {
        $this->startGame(['loup_garou', 'loup_garou', 'villageois', 'villageois', 'villageois']);

        $this->asMaster('games.master.night');
        $this->play(1, ['target' => $this->p[3]->id]);
        $this->play(2, ['target' => $this->p[4]->id]);
        $this->asMaster('games.master.victim', ['player_id' => $this->p[5]->id]);
        $this->asMaster('games.master.next');

        $this->assertFalse($this->alive(5));
        $this->assertTrue($this->alive(3));

        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[3]->id]);
        $this->assertFalse($this->alive(3));
        $this->asMaster('games.master.revive', ['player_id' => $this->p[3]->id]);
        $this->assertTrue($this->alive(3));
    }

    public function test_live_state_endpoint_changes_only_when_the_screen_changes(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois']);

        $url = route('games.state', $this->game);
        $first = $this->actingAs($this->p[3]->user)->getJson($url)->assertOk()->json();
        $again = $this->actingAs($this->p[3]->user)->getJson($url)->json();
        $this->assertSame($first['hash'], $again['hash']);

        $this->asMaster('games.master.night');
        $afterNight = $this->actingAs($this->p[3]->user)->getJson($url)->json();
        $this->assertNotSame($first['hash'], $afterNight['hash']);

        // Le choix de la voyante ne change rien à l'écran d'un villageois endormi.
        $this->play(2, ['target' => $this->p[1]->id]);
        $same = $this->actingAs($this->p[3]->user)->getJson($url)->json();
        $this->assertSame($afterNight['hash'], $same['hash']);
    }

    public function test_flute_player_wins_when_everyone_is_charmed(): void
    {
        $this->startGame(['loup_garou', 'joueur_de_flute', 'villageois', 'villageois']);

        $this->asMaster('games.master.night');
        $this->assertSame('loups', $this->step());
        $this->asMaster('games.master.next');   // les loups ne jouent pas
        $this->assertSame('joueur_de_flute', $this->step());
        $this->play(2, ['targets' => [$this->p[1]->id, $this->p[3]->id]]);
        $this->asMaster('games.master.next');

        $this->asMaster('games.master.night'); // pas encore : on est le jour
        $this->assertSame('day', $this->fresh()->phase);
        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[4]->id]);

        $this->assertSame('joueur_de_flute', $this->fresh()->winner);
    }

    /** Ajoute des informations secrètes à l'état de la partie (couple, etc.). */
    private function setState(array $values): void
    {
        $game = $this->fresh();
        $game->state = array_merge($game->state ?? [], $values);
        $game->save();
    }

    private function masterHtml(): string
    {
        return $this->actingAs($this->master)->getJson(route('games.state', $this->game))->json('html');
    }

    public function test_master_sees_the_couple_the_infected_and_the_charmed_in_the_secret_panel(): void
    {
        $this->startGame(['loup_garou', 'infect_pere_des_loups', 'voyante', 'joueur_de_flute', 'villageois', 'villageois']);

        $this->setState(['lovers' => [$this->p[3]->id, $this->p[5]->id]]);
        $this->p[6]->setFlag('infected', true);
        $this->p[6]->save();
        $this->p[4]->setFlag('charmed', true);
        $this->p[4]->save();

        $html = $this->masterHtml();

        $this->assertStringContainsString('Infos secrètes', $html);
        foreach (['Le couple', 'Infecté', 'Envoûtés', 'Loups-garous'] as $title) {
            $this->assertStringContainsString($title, $html);
        }
        // Chaque joueur concerné est nommé dans la synthèse.
        $this->assertStringContainsString($this->p[3]->user->pseudo, $html);
        $this->assertStringContainsString($this->p[6]->user->pseudo, $html);

        // Les rôles du roster sont dans la page mais masqués par défaut, avec un bouton pour chacun.
        $this->assertStringContainsString('data-reveal-toggle="p'.$this->p[1]->id.'"', $html);
        $this->assertStringContainsString('data-reveal-all', $html);
        $this->assertStringContainsString('data-revealed="false"', $html);
    }

    public function test_secret_panel_only_lists_what_exists_in_the_game(): void
    {
        $this->startGame(['loup_garou', 'villageois', 'villageois']);

        $html = $this->masterHtml();

        $this->assertStringNotContainsString('Le couple', $html);
        $this->assertStringNotContainsString('Envoûtés', $html);
        $this->assertStringNotContainsString('Pouvoir d&#039;infection', $html);
    }

    public function test_players_never_receive_the_master_secret_panel(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'cupidon', 'villageois']);
        $this->setState(['lovers' => [$this->p[3]->id, $this->p[4]->id]]);

        $html = $this->actingAs($this->p[2]->user)->getJson(route('games.state', $this->game))->json('html');

        $this->assertStringNotContainsString('Infos secrètes', $html);
        $this->assertStringNotContainsString('data-reveal', $html);
        $this->assertStringNotContainsString('Le couple', $html);
    }

    public function test_master_sees_who_voted_for_whom_but_players_do_not(): void
    {
        $this->startGame(['loup_garou', 'villageois', 'villageois', 'villageois']);
        $this->asMaster('games.master.night');
        $this->asMaster('games.master.next');
        $this->asMaster('games.master.vote');

        $this->play(2, ['target' => $this->p[3]->id]);

        $html = $this->masterHtml();
        $this->assertStringContainsString('n°2 '.$this->p[2]->user->pseudo, $html);
        $this->assertStringContainsString('→ n°3 '.$this->p[3]->user->pseudo, $html);
        $this->assertStringContainsString("n'a pas voté", $html);

        $playerHtml = $this->actingAs($this->p[4]->user)->getJson(route('games.state', $this->game))->json('html');
        $this->assertStringNotContainsString('→ n°3', $playerHtml);
    }

    private function openVote(array $roles): void
    {
        $this->startGame($roles);
        $this->asMaster('games.master.night');
        $this->asMaster('games.master.next');
        $this->asMaster('games.master.vote');
        $this->assertSame('vote', $this->fresh()->phase);
    }

    public function test_players_vote_for_other_living_players_only(): void
    {
        $this->openVote(['loup_garou', 'loup_garou', 'villageois', 'villageois', 'villageois']);
        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[5]->id]);

        $this->play(3, ['target' => $this->p[3]->id])->assertSessionHas('error');   // pas pour soi-même
        $this->play(3, ['target' => $this->p[5]->id])->assertSessionHas('error');   // pas pour un mort
        $this->play(3, ['target' => 999999])->assertSessionHas('error');            // ni pour un inconnu
        $this->play(3, [])->assertSessionHas('error');                              // ni pour personne
        $this->assertDatabaseCount('game_actions', 0);

        $this->play(3, ['target' => $this->p[1]->id])->assertSessionMissing('error');
        $this->assertDatabaseCount('game_actions', 1);
    }

    public function test_a_voter_can_change_their_vote_until_the_master_closes_it(): void
    {
        $this->openVote(['loup_garou', 'loup_garou', 'villageois', 'villageois', 'villageois']);

        $this->play(3, ['target' => $this->p[1]->id]);
        $this->play(3, ['target' => $this->p[2]->id]);
        $this->assertDatabaseCount('game_actions', 1);

        $this->asMaster('games.master.close');
        $this->assertFalse($this->alive(2));
        $this->assertTrue($this->alive(1));

        // Une fois le vote clos, plus personne ne peut voter.
        $this->play(4, ['target' => $this->p[1]->id])->assertSessionHas('error');
    }

    public function test_dead_players_and_players_who_lost_their_vote_cannot_vote(): void
    {
        $this->openVote(['loup_garou', 'loup_garou', 'idiot_du_village', 'villageois', 'villageois']);
        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[4]->id]);
        $this->p[3]->setFlag('no_vote', true);
        $this->p[3]->save();

        $this->play(4, ['target' => $this->p[1]->id])->assertSessionHas('error');   // mort
        $this->play(3, ['target' => $this->p[1]->id])->assertSessionHas('error');   // idiot démasqué
        $this->assertDatabaseCount('game_actions', 0);
    }

    public function test_someone_outside_the_game_cannot_vote(): void
    {
        $this->openVote(['loup_garou', 'villageois', 'villageois']);

        $this->actingAs(User::factory()->create())
            ->post(route('games.play', $this->game), ['target' => $this->p[1]->id])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('game_actions', 0);
    }

    public function test_votes_are_not_counted_outside_the_vote_phase(): void
    {
        $this->startGame(['loup_garou', 'villageois', 'villageois']);
        $this->asMaster('games.master.night');
        $this->asMaster('games.master.next');   // jour : le vote n'est pas encore ouvert

        $this->assertSame('day', $this->fresh()->phase);
        $this->play(2, ['target' => $this->p[1]->id])->assertSessionHas('error');
        $this->assertDatabaseCount('game_actions', 0);
    }

    public function test_game_state_is_not_exposed_to_outsiders(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois']);

        $html = $this->actingAs(User::factory()->create())->getJson(route('games.state', $this->game))->json('html');
        $this->assertStringNotContainsString('Voyante', $html);
        $this->assertStringNotContainsString('Ton rôle', $html);
    }

    private function playerHtml(int $number): string
    {
        return $this->actingAs($this->p[$number]->user)->getJson(route('games.state', $this->game))->json('html');
    }

    public function test_master_runs_a_timer_for_the_debate_and_the_vote_that_everyone_sees(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois']);

        $this->asMaster('games.master.night');
        $this->asMaster('games.master.timer', ['seconds' => 120])->assertSessionHas('error'); // pas la nuit
        $this->asMaster('games.master.next');
        $this->asMaster('games.master.next');
        $this->assertSame('day', $this->fresh()->phase);

        $this->actingAs($this->p[3]->user)->post(route('games.master.timer', $this->game), ['seconds' => 120])->assertForbidden();
        $this->asMaster('games.master.timer', ['seconds' => 7])->assertSessionHas('error'); // durée non proposée
        $this->asMaster('games.master.timer', ['seconds' => 120])->assertSessionMissing('error');
        $this->assertStringContainsString('Temps de débat', $this->playerHtml(3));

        // Le minuteur du débat s'efface à l'ouverture du vote ; le maître peut en lancer un pour le vote.
        $this->asMaster('games.master.vote');
        $this->assertStringNotContainsString('data-timer', $this->playerHtml(3));
        $this->asMaster('games.master.timer', ['seconds' => 60]);
        $this->assertStringContainsString('Temps pour voter', $this->playerHtml(3));

        $this->asMaster('games.master.timer', ['seconds' => 0]);
        $this->assertStringNotContainsString('data-timer', $this->playerHtml(3));
    }

    public function test_ended_game_reveals_everything_and_can_be_relaunched_with_the_same_players(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois']);
        $this->game->forceFill(['ghost_mode' => true])->save();

        $this->asMaster('games.relaunch')->assertSessionHas('error'); // pas encore terminée

        $this->asMaster('games.master.night');
        $this->play(2, ['target' => $this->p[1]->id]);
        $this->asMaster('games.master.next');
        $this->play(1, ['target' => $this->p[3]->id]);
        $this->asMaster('games.master.next');
        $this->asMaster('games.master.vote');
        $this->play(2, ['target' => $this->p[1]->id]);
        $this->play(4, ['target' => $this->p[1]->id]);

        // Tant que la partie tourne, les secrets du maître restent cachés aux joueurs.
        $this->assertStringNotContainsString('Les loups dévorent', $this->playerHtml(4));

        $this->asMaster('games.master.close');
        $this->assertSame('village', $this->fresh()->winner);

        $html = $this->playerHtml(4);
        $this->assertStringContainsString('Récap de la partie', $html);
        $this->assertStringContainsString('Les loups dévorent', $html);
        $this->assertStringContainsString('n°4 '.e($this->p[4]->user->pseudo).' → n°1 '.e($this->p[1]->user->pseudo), $html);

        $this->actingAs($this->p[2]->user)->post(route('games.relaunch', $this->game))->assertForbidden();

        $this->asMaster('games.relaunch');
        $next = Game::whereKeyNot($this->game->id)->sole();
        $this->assertSame($next->id, $this->fresh()->next_game_id);
        $this->assertTrue($next->isWaiting());
        $this->assertTrue($next->ghost_mode);
        $this->assertSame($this->master->id, $next->master_id);
        $this->assertEquals(
            collect($this->p)->map(fn (GamePlayer $p) => $p->user_id)->all(),
            $next->players->pluck('user_id', 'number')->all(),
        );
        $this->assertEquals(
            ['loup_garou' => 1, 'villageois' => 2, 'voyante' => 1],
            $next->roles->pluck('count', 'role')->sortKeys()->all(),
        );

        // Un second clic renvoie vers la même nouvelle partie, et l'ancienne y redirige les joueurs.
        $this->asMaster('games.relaunch')->assertRedirect(route('games.show', $next));
        $this->assertDatabaseCount('games', 2);
        $this->assertStringContainsString('data-next-game="'.route('games.show', $next).'"', $this->playerHtml(4));
    }

    public function test_dead_players_see_every_secret_only_in_ghost_mode(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'cupidon', 'villageois', 'villageois']);
        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[4]->id]);

        $html = $this->playerHtml(4);
        $this->assertStringNotContainsString('Mode fantôme', $html);
        $this->assertStringNotContainsString('Cupidon', $html);

        $this->game->forceFill(['ghost_mode' => true])->save();

        $html = $this->playerHtml(4);
        $this->assertStringContainsString('Mode fantôme', $html);
        $this->assertStringContainsString('Cupidon', $html);
        $this->assertStringContainsString('Le maître du jeu élimine', $html); // journal secret

        // Les vivants ne voient toujours rien.
        $html = $this->playerHtml(5);
        $this->assertStringNotContainsString('Mode fantôme', $html);
        $this->assertStringNotContainsString('Cupidon', $html);
    }

    public function test_a_night_action_shows_no_success_banner_that_neighbours_could_see(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois']);
        $this->asMaster('games.master.night');

        $this->play(2, ['target' => $this->p[1]->id])->assertSessionHasNoErrors()->assertSessionMissing('status');
        $this->assertStringContainsString('Choix enregistré.', $this->playerHtml(2)); // confirmé dans la consigne
    }

    public function test_secret_and_private_log_lines_stay_masked_on_screen_during_the_game(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'cupidon', 'villageois', 'villageois']);
        $this->game->forceFill(['ghost_mode' => true])->save();
        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[4]->id]);
        GameEvent::create([
            'game_id' => $this->game->id, 'day_number' => 0, 'visibility' => GameEvent::PLAYER,
            'game_player_id' => $this->p[5]->id, 'message' => 'Le modèle est mort : tu deviens loup-garou.',
        ]);

        // Le fantôme : la ligne secrète suit le bouton « Tout voir » du mode fantôme.
        $ghost = $this->playerHtml(4);
        $this->assertStringContainsString('data-reveal="ghost" data-revealed="false"', $ghost);
        $this->assertStringContainsString('Secret du maître, masqué', $ghost);

        // Le maître : un bouton pour afficher les secrets du journal.
        $master = $this->actingAs($this->master)->getJson(route('games.state', $this->game))->json('html');
        $this->assertStringContainsString('data-reveal-toggle="log"', $master);

        // L'info privée ne se lit qu'en maintenant sa fiche, et n'est plus en rouge.
        $private = $this->playerHtml(5);
        $this->assertStringContainsString('log-private', $private);
        $this->assertStringContainsString('maintiens ta fiche pour la lire', $private);
    }

    public function test_player_is_alerted_only_when_an_action_waits_for_them(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois']);
        $this->assertStringNotContainsString('data-attention', $this->playerHtml(2));

        $this->asMaster('games.master.night'); // la voyante est réveillée
        $this->assertStringContainsString('data-attention-night="1"', $this->playerHtml(2));
        $this->assertStringNotContainsString('data-attention', $this->playerHtml(3));

        $this->play(2, ['target' => $this->p[1]->id]);
        $this->assertStringNotContainsString('data-attention', $this->playerHtml(2));
    }

    public function test_living_players_get_a_hidden_card_and_private_notes(): void
    {
        $this->startGame(['loup_garou', 'voyante', 'villageois', 'villageois']);

        $html = $this->playerHtml(3);
        $this->assertStringContainsString('data-hold-trigger', $html);
        $this->assertStringContainsString('data-note-for="'.$this->p[1]->id.'"', $html);
        $this->assertStringNotContainsString('data-note-for="'.$this->p[3]->id.'"', $html); // pas de note sur soi

        // Un mort n'a plus de carte à cacher ni de notes à prendre.
        $this->asMaster('games.master.eliminate', ['player_id' => $this->p[3]->id]);
        $html = $this->playerHtml(3);
        $this->assertStringNotContainsString('data-hold-trigger', $html);
        $this->assertStringNotContainsString('data-note-for', $html);
    }
}
