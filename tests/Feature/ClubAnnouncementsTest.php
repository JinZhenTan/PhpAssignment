<?php

/*
 * Automated tests: club announcements and the committee's club logo (Module 2).
 * Author: Ng Shao Kang (Member A)
 * The committee sends news with an optional picture; members are notified and read it on the
 * club page and My clubs; outsiders do not see it; only the president or secretary changes the logo.
 */

namespace Tests\Feature;

use App\Models\Club;
use App\Models\ClubAnnouncement;
use App\Models\EquipmentItem;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ClubAnnouncementsTest extends TestCase
{
    private array $before = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->before = glob(public_path('uploads/*/*.jpg')) ?: [];
    }

    protected function tearDown(): void
    {
        foreach (array_diff(glob(public_path('uploads/*/*.jpg')) ?: [], $this->before) as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function computing(): Club
    {
        return Club::where('name', 'Computer Society')->firstOrFail();
    }

    public function test_committee_sends_an_announcement_with_a_picture_and_members_are_told(): void
    {
        $club = $this->computing();
        $this->as('ong.zixuan')->get('/committee/announcements')->assertOk()->assertSee('New announcement');

        $this->as('ong.zixuan')->post('/committee/announcements', [
            'title' => 'Workshop room changed',
            'body'  => 'The Git workshop moves to DK B this Thursday.',
            'image' => UploadedFile::fake()->image('room.png', 900, 600),
        ])->assertRedirect()->assertSessionHas('status');

        $post = ClubAnnouncement::where('title', 'Workshop room changed')->firstOrFail();
        $this->assertSame($club->id, $post->club_id);
        $this->assertMatchesRegularExpression('#^announcements/[A-Za-z0-9]{32}\.jpg$#', $post->image_path);
        $this->assertFileExists(public_path('uploads/'.$post->image_path));

        // Every other member is notified; the author is not.
        $member = $this->user('aiman.rahman');
        $this->assertTrue($this->notices($member)->contains(fn ($n) => str_contains($n['title'], 'Workshop room changed')));
        $this->assertFalse($this->notices($this->user('ong.zixuan'))->contains(fn ($n) => str_contains($n['title'], 'Workshop room changed')));

        // Members read it on the club page and on My clubs, picture included.
        $this->as($member)->get('/clubs/'.$club->id)->assertOk()->assertSee('Workshop room changed')->assertSee('DK B this Thursday')->assertSee($post->image_path);
        $this->as($member)->get('/clubs')->assertOk()->assertSee('Latest from your clubs')->assertSee('Workshop room changed');
        // The advisor and Student Affairs can read it too.
        $this->as('yeoh.siewlan')->get('/clubs/'.$club->id)->assertOk()->assertSee('Workshop room changed');
        $this->as('rachel.ooi')->get('/clubs/'.$club->id)->assertOk()->assertSee('Workshop room changed');
    }

    public function test_outsiders_and_plain_members_cannot_read_or_send(): void
    {
        $club = $this->computing();
        // arjun.nair is not in Computer Society: he sees the club but not its announcements.
        $this->as('arjun.nair')->get('/clubs/'.$club->id)->assertOk()->assertSee('For members only')->assertDontSee('Hackathon teams open');
        $this->as('aiman.rahman')->get('/clubs/'.$club->id)->assertOk()->assertSee('Hackathon teams open');
        // A plain member is not on the committee.
        $this->as('aiman.rahman')->get('/committee/announcements')->assertForbidden();
        $this->as('aiman.rahman')->post('/committee/announcements', ['title' => 'x', 'body' => 'y'])->assertForbidden();
        $this->assertDatabaseMissing('club_announcements', ['title' => 'x']);
    }

    public function test_announcements_are_checked_and_scoped_to_the_own_club(): void
    {
        $this->as('ong.zixuan')->post('/committee/announcements', ['title' => '', 'body' => ''])->assertSessionHasErrors(['title', 'body']);
        $this->as('ong.zixuan')->post('/committee/announcements', ['title' => 'Bad file', 'body' => 'x', 'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('club_announcements', ['title' => 'Bad file']);

        // Another club's committee cannot delete it; its own committee can, and the picture goes too.
        $this->as('ong.zixuan')->post('/committee/announcements', ['title' => 'To delete', 'body' => 'x', 'image' => UploadedFile::fake()->image('a.jpg', 300, 300)]);
        $post = ClubAnnouncement::where('title', 'To delete')->firstOrFail();
        $file = public_path('uploads/'.$post->image_path);
        $this->as('tan.meiling')->post('/committee/announcements/'.$post->id.'/delete')->assertNotFound();
        $this->as('ong.zixuan')->post('/committee/announcements/'.$post->id.'/delete')->assertRedirect();
        $this->assertModelMissing($post);
        $this->assertFileDoesNotExist($file);
    }

    public function test_president_changes_the_club_logo_but_a_treasurer_cannot(): void
    {
        $club = $this->computing();
        $this->as('ong.zixuan')->post('/committee/logo', ['image' => UploadedFile::fake()->image('logo.png', 400, 400)])->assertRedirect();
        $this->assertMatchesRegularExpression('#^clubs/[A-Za-z0-9]{32}\.jpg$#', $club->fresh()->image_path);
        $this->as('ong.zixuan')->post('/committee/logo', ['remove_image' => 1])->assertRedirect();
        $this->assertNull($club->fresh()->image_path);

        $this->as('chong.kaixuan')->post('/committee/logo', ['image' => UploadedFile::fake()->image('logo.png', 400, 400)])->assertForbidden();
    }

    public function test_staff_add_a_condition_photo_to_a_tracked_item(): void
    {
        $item = EquipmentItem::where('status', 'available')->firstOrFail();
        $this->as('siti.nurhaliza')->put('/equipment/items/'.$item->id, [
            'status' => 'damaged', 'condition_note' => 'Cracked frame', 'image' => UploadedFile::fake()->image('crack.jpg', 800, 600),
        ])->assertRedirect();
        $item->refresh();
        $this->assertSame('damaged', $item->status);
        $this->assertMatchesRegularExpression('#^items/[A-Za-z0-9]{32}\.jpg$#', $item->image_path);
        $this->as('siti.nurhaliza')->get('/equipment')->assertOk()->assertSee($item->image_path);
        $this->as('aiman.rahman')->put('/equipment/items/'.$item->id, ['status' => 'available'])->assertForbidden();
    }
}
