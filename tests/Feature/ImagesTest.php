<?php

/*
 * Automated tests: picture uploads (all members).
 * Author: Ng Shao Kang (Member A), Tan Jin Zhen (Member B), Tang Jun Ping (Member C), Ng Wei Hong (Member D)
 * Event posters, club logos, facility and equipment photos, fault photos and profile photos:
 * every upload is checked, re-saved as a fresh JPEG with a random name, shown on the page, and removable.
 */

namespace Tests\Feature;

use App\Models\Club;
use App\Models\Equipment;
use App\Models\Event;
use App\Models\Facility;
use App\Models\FaultReport;
use App\Support\Images;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImagesTest extends TestCase
{
    private array $before = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->before = $this->uploads();
    }

    protected function tearDown(): void
    {
        foreach (array_diff($this->uploads(), $this->before) as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function uploads(): array
    {
        return glob(public_path('uploads/*/*.jpg')) ?: [];
    }

    private function proposal(array $over = []): array
    {
        $slot = $this->freeSlot(Facility::find(12), 5, 2);

        return $over + ['title' => 'Poster Night', 'description' => 'Bring a friend.', 'category' => 'cultural', 'date' => $slot->toDateString(),
            'start_time' => $slot->format('H:i'), 'end_time' => $slot->copy()->addHours(2)->format('H:i'), 'quota' => 60, 'budget' => 0,
            'merit_points' => 2, 'facility_id' => 12, 'action' => 'draft'];
    }

    public function test_an_event_poster_is_saved_as_a_new_jpeg_and_shown(): void
    {
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['image' => UploadedFile::fake()->image('poster.png', 2400, 1200)]))->assertRedirect();
        $event = Event::where('title', 'Poster Night')->firstOrFail();

        $this->assertMatchesRegularExpression('#^events/[A-Za-z0-9]{32}\.jpg$#', $event->image_path);
        $file = public_path('uploads/'.$event->image_path);
        [$w, $h, $type] = getimagesize($file);
        $this->assertSame(IMAGETYPE_JPEG, $type);
        $this->assertSame([Images::MAX_SIDE, 800], [$w, $h]); // shrunk to fit, shape kept

        $this->as('tan.meiling')->get("/committee/proposals/{$event->id}/edit")->assertOk()->assertSee($event->image_path)->assertSee('Remove this picture');
    }

    public function test_a_replaced_or_removed_picture_is_deleted_from_disk(): void
    {
        $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['image' => UploadedFile::fake()->image('a.jpg', 400, 300)]));
        $event = Event::where('title', 'Poster Night')->firstOrFail();
        $first = public_path('uploads/'.$event->image_path);

        $this->as('tan.meiling')->put("/committee/proposals/{$event->id}", $this->proposal(['image' => UploadedFile::fake()->image('b.jpg', 400, 300)]));
        $this->assertFileDoesNotExist($first);
        $second = public_path('uploads/'.$event->refresh()->image_path);
        $this->assertFileExists($second);

        $this->as('tan.meiling')->put("/committee/proposals/{$event->id}", $this->proposal(['remove_image' => '1']));
        $this->assertNull($event->refresh()->image_path);
        $this->assertFileDoesNotExist($second);
    }

    public function test_files_that_are_not_pictures_are_refused(): void
    {
        $bad = [
            UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf'),
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo "hi"; ?>'),
            UploadedFile::fake()->image('huge.jpg', 100, 100)->size(Images::MAX_KB + 1),
        ];
        foreach ($bad as $file) {
            $this->as('tan.meiling')->post('/committee/proposals', $this->proposal(['image' => $file]))->assertSessionHasErrors('image');
        }
        $this->assertSame(0, Event::where('title', 'Poster Night')->count());
        $this->assertSame($this->before, $this->uploads());
    }

    public function test_a_fault_report_can_carry_a_photo_staff_can_see(): void
    {
        $room = Facility::where('status', 'available')->where('type', 'room')->firstOrFail();
        $this->as('aiman.rahman')->post('/faults', ['facility_id' => $room->id, 'description' => 'Projector cable is cut.', 'priority' => 'medium',
            'image' => UploadedFile::fake()->image('cable.jpg', 800, 600)])->assertSessionHas('status');
        $report = FaultReport::latest('id')->firstOrFail();
        $this->assertStringStartsWith('faults/', $report->image_path);

        $this->as('siti.nurhaliza')->get('/faults')->assertOk()->assertSee($report->image_path)->assertSee('Photo of the problem at '.$room->name);
    }

    public function test_staff_set_facility_and_equipment_photos_and_students_cannot(): void
    {
        $type = Equipment::firstOrFail();
        $this->as('aiman.rahman')->post("/equipment/{$type->id}/image", ['image' => UploadedFile::fake()->image('x.jpg')])->assertStatus(403);
        $this->as('siti.nurhaliza')->post("/equipment/{$type->id}/image", ['image' => UploadedFile::fake()->image('x.jpg', 300, 300)])->assertSessionHas('status');
        $this->assertStringStartsWith('equipment/', $type->refresh()->image_path);
        $this->as('aiman.rahman')->get('/borrow')->assertSee($type->image_path);
    }

    public function test_a_club_logo_and_a_profile_photo(): void
    {
        $club = Club::where('status', 'approved')->firstOrFail();
        $this->as('rachel.ooi')->put("/admin/clubs/{$club->id}", ['name' => $club->name, 'description' => $club->description, 'advisor_id' => $club->advisor_id,
            'status' => 'approved', 'image' => UploadedFile::fake()->image('logo.png', 500, 500)])->assertRedirect();
        $this->assertStringStartsWith('clubs/', $club->refresh()->image_path);
        $this->as('aiman.rahman')->get("/clubs/{$club->id}")->assertSee($club->image_path);

        $this->as('aiman.rahman')->put('/profile', ['image' => UploadedFile::fake()->image('me.jpg', 300, 300)])->assertSessionHas('status');
        $me = $this->user('aiman.rahman')->refresh();
        $this->assertStringStartsWith('profiles/', $me->image_path);
        $this->as($me)->get('/')->assertSee('<img class="avatar" src="'.$me->imageUrl().'"', false);
    }

    public function test_only_files_inside_uploads_are_ever_deleted(): void
    {
        $outside = public_path('robots.txt');
        Images::delete('../robots.txt');
        Images::delete('events/../../robots.txt');
        $this->assertFileExists($outside);
    }
}
