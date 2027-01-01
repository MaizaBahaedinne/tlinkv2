<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostAttachment;
use App\Models\Profile;
use App\Models\User;
use App\Support\Thumbnail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Les pages reçoivent des images à la taille affichée, sans jamais toucher aux originaux ni à leurs droits de lecture. */
class ThumbnailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    /** Image bruitée : sans détail, un JPEG de test pèserait moins lourd que sa vignette. */
    private function photo(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);

        for ($x = 0; $x < $width; $x += 4) {
            for ($y = 0; $y < $height; $y += 4) {
                imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, ($x * 7919 + $y * 104729) % 0xFFFFFF);
            }
        }

        ob_start();
        imagejpeg($image, null, 95);

        return (string) ob_get_clean();
    }

    public function test_an_avatar_is_served_reduced_from_the_second_page_on(): void
    {
        Storage::disk('public')->put('profiles/avatars/moi.jpg', $this->photo(1600, 1200));
        $user = User::factory()->create();
        $profile = Profile::query()->updateOrCreate(['user_id' => $user->id], ['photo_path' => 'profiles/avatars/moi.jpg']);

        $this->assertStringEndsWith('profiles/avatars/moi.jpg', $profile->photoUrl());
        $this->actingAs($user)->get(route('notifications.index'))->assertOk();

        $this->assertStringEndsWith('.webp', $profile->photoUrl());
        $size = getimagesizefromstring(Storage::disk('public')->get(Thumbnail::publicPath('profiles/avatars/moi.jpg', Thumbnail::AVATAR)));
        $this->assertSame([320, 240], [$size[0], $size[1]]);
        Storage::disk('public')->assertExists('profiles/avatars/moi.jpg');
    }

    public function test_an_unreadable_image_and_a_gif_keep_their_original(): void
    {
        Storage::disk('public')->put('faux.jpg', 'pas une image');
        Storage::disk('public')->put('anime.gif', UploadedFile::fake()->image('anime.gif', 900, 900)->getContent());

        $this->assertNull(Thumbnail::make('public', 'faux.jpg', 320, 'public'));
        $this->assertNull(Thumbnail::make('public', 'anime.gif', 320, 'public'));
        $this->assertNull(Thumbnail::make('public', 'absent.jpg', 320, 'public'));
    }

    public function test_a_reduced_post_photo_follows_the_audience_of_its_post(): void
    {
        Storage::disk('public')->put('posts/images/photo.jpg', $this->photo(2000, 1000));
        $author = User::factory()->create();
        $post = Post::query()->create(['user_id' => $author->id, 'type' => 'image', 'visibility' => 'restricted', 'sentiment' => 'neutral', 'content' => 'Photo', 'published_at' => now()]);
        $attachment = PostAttachment::query()->create(['post_id' => $post->id, 'disk' => 'public', 'path' => 'posts/images/photo.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 5]);
        $url = route('posts.attachments.show', ['attachment' => $attachment->id, 'w' => 640]);

        $response = $this->actingAs($author)->get($url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertSame(640, getimagesizefromstring($response->streamedContent())[0]);
        $this->assertSame([], Storage::disk('public')->allFiles('thumbs'));

        // Une largeur non proposée sert l'original, sans créer de fichier.
        $this->get(route('posts.attachments.show', ['attachment' => $attachment->id, 'w' => 641]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertCount(1, Storage::disk('local')->allFiles('thumbs'));

        $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    }

    public function test_older_posts_follow_the_feed_order_and_the_audience(): void
    {
        $author = User::factory()->create();
        $member = User::factory()->create();

        foreach (range(1, 15) as $number) {
            Post::query()->create(['user_id' => $author->id, 'type' => 'text', 'visibility' => $number === 3 ? 'restricted' : 'authenticated', 'sentiment' => 'neutral', 'content' => "P{$number}", 'published_at' => now()->startOfDay()->addMinutes(intdiv($number, 2))]);
        }

        $first = $this->actingAs($member)->getJson('/feed/posts')->json('posts');
        $older = $this->getJson('/feed/posts/'.end($first)['id'].'/precedentes')->assertOk()->assertJsonPath('has_more', false);

        $this->assertSame(['P2', 'P1'], array_column($older->json('posts'), 'content'));
    }
}
