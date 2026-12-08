<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\User;
use App\Services\AvatarOptimizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarOptimizerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_an_uploaded_photo_is_stored_as_a_small_square(): void
    {
        $this->post(route('register'), [
            'pseudo' => 'Camille',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
            'avatar' => UploadedFile::fake()->image('vacances.jpg', 1600, 900),
        ])->assertSessionHasNoErrors();

        $path = User::firstOrFail()->avatar;
        [$width, $height] = getimagesize(Storage::disk('public')->path($path));

        $this->assertStringStartsWith('avatars/', $path);
        $this->assertSame([AvatarOptimizer::SIZE, AvatarOptimizer::SIZE], [$width, $height]);
    }

    public function test_the_command_converts_existing_photos_once_and_keeps_shared_ones_linked(): void
    {
        $old = UploadedFile::fake()->image('ancienne.png', 900, 900)->store('game-avatars', 'public');
        $user = User::factory()->create();
        $players = collect([1, 2])->map(function () use ($user, $old) {
            $game = Game::create(['name' => 'X', 'creator_id' => $user->id, 'master_id' => $user->id, 'max_players' => 4]);

            return GamePlayer::create(['game_id' => $game->id, 'user_id' => $user->id, 'number' => 1, 'avatar' => $old]);
        });

        $this->artisan('avatars:optimize')->expectsOutput('1 photo(s) réduite(s).')->assertSuccessful();

        $new = $players[0]->fresh()->avatar;
        $this->assertNotSame($old, $new);
        $this->assertSame($new, $players[1]->fresh()->avatar);
        Storage::disk('public')->assertExists($new);
        Storage::disk('public')->assertMissing($old);

        $this->artisan('avatars:optimize')->expectsOutput('0 photo(s) réduite(s).')->assertSuccessful();
    }
}
