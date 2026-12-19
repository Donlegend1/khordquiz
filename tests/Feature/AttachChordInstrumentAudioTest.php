<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Support\NoteSample;
use App\Support\QuizCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachChordInstrumentAudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Cache::flush();
        (new \ReflectionProperty(NoteSample::class, 'instrumentFilesMemo'))->setValue(null, []);
    }

    private function record(string $slug, int $low, int $high): void
    {
        foreach (range($low, $high) as $midi) {
            $label = array_keys(NoteSample::CHROMATIC_SLUGS)[$midi % 12];
            Storage::disk('public')->put(NoteSample::path($slug, NoteSample::equivalentDegree($label) ?? $label, intdiv($midi, 12) - 1), 'sample');
        }
    }

    private function question(Quiz $quiz, string $pianoPath, array $otherSounds = []): QuizQuestion
    {
        $question = QuizQuestion::factory()->create([
            'quiz_id' => $quiz->id, 'position' => $quiz->questions()->count() + 1, 'answer' => 'Major', 'choices' => ['Major', 'Minor'],
        ]);
        $question->audioVariants()->create(['sound' => 'Piano', 'audio_path' => $pianoPath]);
        foreach ($otherSounds as $sound => $path) {
            $question->audioVariants()->create(['sound' => $sound, 'audio_path' => $path]);
        }

        return $question;
    }

    public function test_attaches_only_instruments_whose_recorded_range_plays_the_chord(): void
    {
        $this->record('piano', 21, 108);
        $this->record('flute', 45, 96);
        $this->record('tropar-choir', 60, 62);
        $this->record('bass-guitar', 28, 67);
        $quiz = Quiz::factory()->create(['category' => 'Basic Triads', 'title' => 'Basic Triads · Level 2']);
        $question = $this->question($quiz, 'basic-triads/level2/piano/db-minor.wav', ['EP' => 'basic-triads/level2/ep/db-minor.wav']);

        $this->artisan('audio:attach-chord-instruments')->assertSuccessful();
        $this->assertSame(['EP', 'Piano'], $question->audioVariants()->orderBy('sound')->pluck('sound')->all());

        $this->artisan('audio:attach-chord-instruments', ['--apply' => true])->assertSuccessful();
        $this->artisan('audio:attach-chord-instruments', ['--apply' => true])->assertSuccessful();

        $this->assertSame(['EP', 'Flute', 'Piano'], $question->audioVariants()->orderBy('sound')->pluck('sound')->all());
        $this->assertSame('basic-triads/level2/flute/db-minor.wav', $question->audioVariants()->where('sound', 'Flute')->value('audio_path'));
        $this->assertSame([49, 52, 56], $this->pitches('basic-triads/level2/flute/db-minor.wav'));
    }

    public function test_secondary_eleventh_general_attaches_voicings_borrowed_from_the_primary_category(): void
    {
        $this->record('piano', 21, 108);
        $this->record('flute', 21, 108);
        $quiz = Quiz::factory()->create(['category' => 'Secondary 11th Chords', 'title' => 'General']);
        $borrowed = $this->question($quiz, 'eleventh-degree-chords/level6/piano/c-maj9s11-tt1.wav');
        $own = $this->question($quiz, 'secondary-eleventh-chords/level6/piano/c-maj9s5s11-tt1.wav');

        $this->artisan('audio:attach-chord-instruments', ['--apply' => true])->assertSuccessful();

        foreach ([$borrowed, $own] as $question) {
            $piano = $question->audioVariants()->where('sound', 'Piano')->value('audio_path');
            $flute = $question->audioVariants()->where('sound', 'Flute')->value('audio_path');
            $this->assertSame(str_replace('/piano/', '/flute/', $piano), $flute);
            $this->assertSame($this->pitches($piano), $this->pitches($flute));
        }
    }

    public function test_attached_instrument_appears_in_the_sound_menu_and_plays_its_own_samples(): void
    {
        $this->record('piano', 21, 108);
        $this->record('flute', 45, 96);
        $quiz = Quiz::factory()->create(['category' => 'Basic Triads', 'title' => 'Basic Triads · Level 2', 'question_count' => 1]);
        $this->question($quiz, 'basic-triads/level2/piano/c-major.wav');
        $this->artisan('audio:attach-chord-instruments', ['--apply' => true])->assertSuccessful();
        $member = User::factory()->create(['plan_choice' => 'monthly', 'plan_started_at' => now()->subDay(), 'plan_expires_at' => now()->addMonth()]);

        $quizzes = $this->actingAs($member)->get(route('quiz.category', 'basic-triads'))->assertOk()->viewData('page')['props']['quizzes'];
        $sounds = collect($quizzes)->firstWhere('title', 'Basic Triads · Level 2')['availableSounds'];
        $this->assertContains('Flute', $sounds);
        $this->assertNotContains('Bass Guitar', $sounds);

        $this->post(route('quiz.start', $quiz), ['sound' => 'Flute'])->assertRedirect();
        $notes = $this->get(route('quiz.play', $quiz))->assertOk()->viewData('page')['props']['question']['notes'];
        $this->assertCount(3, $notes);
        foreach ($notes as $note) {
            $this->assertStringContainsString('/notes/flute/', $note['url']);
        }
    }

    public function test_chord_categories_offer_every_instrument_except_the_bass_register(): void
    {
        foreach (['Basic Triads', 'Add 9', '7th Degree Chords', 'Secondary 7th Chords', '9th Degree Chords', 'Secondary 9th Chords', '11th Degree Chords', 'Secondary 11th Chords', '13th Degree Chords', 'Chord Tone Recognition'] as $category) {
            $sounds = QuizCatalog::soundsFor($category, QuizCatalog::subcategories($category)[1]);
            foreach (['Upright Piano', 'Electric Guitar', 'Harpejji', 'Trumpet', 'Tropar Choir', 'Ensemble Choir', 'Sustained Choir', 'Steel Drum', 'Flute', 'Clarinet', 'Oboe', 'Bassoon'] as $instrument) {
                $this->assertContains($instrument, $sounds, $category);
            }
            $this->assertSame([], array_values(array_intersect(['Bass Guitar', 'Upright Bass', 'Tuba'], $sounds)), $category);
        }
    }

    /**
     * Sorted sounding MIDI pitches of a live-mixed path (all fixture banks here are full-chromatic).
     *
     * @return list<int>
     */
    private function pitches(string $path): array
    {
        $names = array_keys(NoteSample::CHROMATIC_SLUGS);
        $pitches = array_map(function (array $note) use ($names): int {
            $label = array_search($note['degree'], ['C' => 'Do', 'D' => 'Re', 'E' => 'Mi', 'F' => 'Fa', 'G' => 'So', 'A' => 'La', 'B' => 'Ti'], true);

            return ($note['octave'] + 1) * 12 + array_search($label ?: $note['degree'], $names, true);
        }, NoteSample::resolve($path) ?? []);
        sort($pitches);

        return $pitches;
    }
}
