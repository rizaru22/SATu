<?php

use App\Enums\AttemptStatus;
use App\Enums\ExamStatus;
use App\Enums\QuestionType;
use App\Enums\RecordStatus;
use App\Enums\RoleName;
use App\Livewire\Exam\AttemptRunner;
use App\Livewire\Exam\ConfirmIdentity;
use App\Livewire\Exam\Login as ExamLogin;
use App\Livewire\Exam\SubjectList;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamRoom;
use App\Models\ExamSitting;
use App\Models\ExamSubject;
use App\Models\Question;
use App\Models\Role;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentExamAttempt;
use App\Models\Subject;
use App\Models\User;
use App\Services\ExamAttemptService;
use App\Services\GradingAndPublicationService;
use App\Services\QuestionDuplicationService;
use App\Services\RoomPlacementService;
use App\Services\RoomTokenService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function createExamScenario(): array
{
    $school = School::factory()->create();
    $adminRole = Role::query()->where('name', RoleName::Admin->value)->firstOrFail();
    $teacherRole = Role::query()->where('name', RoleName::Teacher->value)->firstOrFail();
    $proctorRole = Role::query()->where('name', RoleName::Proctor->value)->firstOrFail();

    $admin = User::factory()->create(['school_id' => $school->id]);
    $admin->roles()->attach($adminRole);

    $teacher = User::factory()->create(['school_id' => $school->id]);
    $teacher->roles()->attach($teacherRole);

    $proctor = User::factory()->create(['school_id' => $school->id]);
    $proctor->roles()->attach($proctorRole);

    $class = SchoolClass::factory()->create(['school_id' => $school->id]);
    $subject = Subject::factory()->create(['school_id' => $school->id]);
    $student = Student::factory()->create([
        'school_id' => $school->id,
        'class_id' => $class->id,
        'name' => 'Siti Aminah',
    ]);

    $exam = Exam::factory()->create([
        'school_id' => $school->id,
        'code' => 'SAS-2026',
        'tab_switch_limit' => 2,
        'status' => ExamStatus::Active->value,
        'created_by' => $admin->id,
    ]);

    $examSubject = ExamSubject::factory()->create([
        'exam_id' => $exam->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'duration_minutes' => 60,
        'status' => ExamStatus::Active->value,
    ]);
    $examSubject->classes()->attach($class->id);

    $qMc = Question::factory()->create([
        'exam_subject_id' => $examSubject->id,
        'type' => QuestionType::MultipleChoice->value,
        'prompt' => '2 + 2 = ?',
        'options' => [
            ['key' => 'A', 'label' => '3'],
            ['key' => 'B', 'label' => '4'],
        ],
        'answer_key' => ['key' => 'B'],
        'score_weight' => '30.00',
        'position' => 1,
    ]);

    $qShort = Question::factory()->create([
        'exam_subject_id' => $examSubject->id,
        'type' => QuestionType::ShortAnswer->value,
        'prompt' => 'Ibu kota Jawa Barat?',
        'options' => null,
        'answer_key' => ['text' => 'Bandung'],
        'accepted_answers' => ['Kota Bandung'],
        'score_weight' => '30.00',
        'position' => 2,
    ]);

    $qEssay = Question::factory()->create([
        'exam_subject_id' => $examSubject->id,
        'type' => QuestionType::Essay->value,
        'prompt' => 'Jelaskan prinsip kerja rangkaian seri.',
        'options' => null,
        'answer_key' => null,
        'score_weight' => '40.00',
        'position' => 3,
    ]);

    $sitting = ExamSitting::factory()->create([
        'exam_id' => $exam->id,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addHours(4),
        'status' => RecordStatus::Active->value,
    ]);

    $room1 = ExamRoom::factory()->create([
        'exam_sitting_id' => $sitting->id,
        'proctor_id' => $proctor->id,
    ]);

    $room2 = ExamRoom::factory()->create([
        'exam_sitting_id' => $sitting->id,
        'proctor_id' => $proctor->id,
    ]);

    $assignment = ExamAssignment::factory()->create([
        'exam_id' => $exam->id,
        'student_id' => $student->id,
        'username' => 'sas_siti',
        'password' => 'rahasia123',
        'issued_by' => $admin->id,
    ]);

    app(RoomPlacementService::class)->assignOrMoveStudent($student, $room1, $admin, 'Penempatan awal');

    return compact('school', 'admin', 'teacher', 'proctor', 'class', 'subject', 'student', 'exam', 'examSubject', 'qMc', 'qShort', 'qEssay', 'sitting', 'room1', 'room2', 'assignment');
}

test('participant authenticates with exam code, confirms identity, uses room token, answers, locks on tab switch, and views score only after publication', function () {
    $data = createExamScenario();
    $tokenResult = app(RoomTokenService::class)->rotateToken($data['room1'], $data['proctor']);
    $plainToken = $tokenResult['plain_token'];

    // Wrong exam code fails
    Livewire::test(ExamLogin::class)
        ->set('examCode', 'WRONG')
        ->set('username', 'sas_siti')
        ->set('password', 'rahasia123')
        ->call('submit')
        ->assertHasErrors(['username']);

    // Valid participant login redirects to identity confirmation
    Livewire::test(ExamLogin::class)
        ->set('examCode', 'sas-2026')
        ->set('username', 'sas_siti')
        ->set('password', 'rahasia123')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('exam.confirm'));

    // Before identity confirmation, subject list redirects back to confirm
    $this->get(route('exam.home'))->assertRedirect(route('exam.confirm'));

    // Confirm identity
    Livewire::test(ConfirmIdentity::class)
        ->assertSee('Siti Aminah')
        ->call('confirm')
        ->assertRedirect(route('exam.home'));

    // Start exam with wrong token fails
    Livewire::test(SubjectList::class)
        ->call('selectSubject', $data['examSubject']->id)
        ->set('roomToken', 'ZZZZZ')
        ->call('startWithToken')
        ->assertHasErrors(['roomToken']);

    // Start exam with valid token creates attempt & snapshots without answer keys
    Livewire::test(SubjectList::class)
        ->call('selectSubject', $data['examSubject']->id)
        ->set('roomToken', $plainToken)
        ->call('startWithToken')
        ->assertHasNoErrors();

    /** @var StudentExamAttempt $attempt */
    $attempt = StudentExamAttempt::query()->firstOrFail();
    expect($attempt->attemptQuestions)->toHaveCount(3);
    expect($attempt->attemptQuestions->first()->question_snapshot)->not->toHaveKey('answer_key');

    // Answer MC, Short Answer (with leading/trailing spaces & mixed case), and Essay
    Livewire::test(AttemptRunner::class, ['attempt' => $attempt])
        ->call('selectSingleOption', 'B')
        ->call('goToQuestion', 2)
        ->set('textAnswer', '  bAnDuNg ')
        ->call('saveTextAnswer')
        ->call('goToQuestion', 3)
        ->set('textAnswer', 'Arus listrik mengalir sama pada tiap komponen.')
        ->call('saveTextAnswer');

    // First tab switch warns, does not lock
    Livewire::test(AttemptRunner::class, ['attempt' => $attempt])
        ->call('recordTabSwitch');
    expect($attempt->refresh()->status)->toBe(AttemptStatus::InProgress);
    expect($attempt->tab_switch_count)->toBe(1);

    // Second tab switch locks attempt
    Livewire::test(AttemptRunner::class, ['attempt' => $attempt])
        ->call('recordTabSwitch');
    expect($attempt->refresh()->status)->toBe(AttemptStatus::Locked);

    // Proctor CANNOT unlock locked attempt
    expect(fn () => app(ExamAttemptService::class)->unlockAttempt($attempt, $data['proctor'], 'Mencoba buka'))
        ->toThrow(AuthorizationException::class);

    // Admin unlocks with mandatory reason
    app(ExamAttemptService::class)->unlockAttempt($attempt, $data['admin'], 'Siswa terputus jaringan');
    expect($attempt->refresh()->status)->toBe(AttemptStatus::InProgress);

    // Proctor moves student to room 2 without losing answers or attempt
    app(RoomPlacementService::class)->assignOrMoveStudent($data['student'], $data['room2'], $data['proctor'], 'Pindah PC');
    expect($data['student']->roomAssignments()->count())->toBe(2);
    expect($data['student']->activeRoomAssignment->exam_room_id)->toBe($data['room2']->id);

    // Submit exam -> MC (30) + ShortAnswer (30) = 60, Essay pending
    Livewire::test(AttemptRunner::class, ['attempt' => $attempt])
        ->call('submitExam');

    $attempt->refresh();
    expect($attempt->status)->toBe(AttemptStatus::Submitted);
    expect($attempt->score_total)->toBe('60.00');

    // Score hidden until teacher publishes results
    $this->get(route('exam.attempt', $attempt))
        ->assertOk()
        ->assertDontSee('60.00')
        ->assertSee('Nilai akan ditampilkan setelah dipublikasikan');

    // Teacher grades essay (+35) and publishes results -> total 95.00
    $essayAnswer = $attempt->attemptQuestions()->where('position', 3)->firstOrFail()->answer;
    $gradingService = app(GradingAndPublicationService::class);
    $gradingService->gradeAnswer($essayAnswer, 35.0, $data['teacher']);
    $gradingService->publishResults($data['examSubject'], $data['teacher']);

    $attempt->refresh();
    expect($attempt->status)->toBe(AttemptStatus::Graded);
    expect($attempt->score_total)->toBe('95.00');

    $this->get(route('exam.attempt', $attempt))
        ->assertOk()
        ->assertSee('95.00');
});

test('duplicating questions creates new records without copying attempts or answers', function () {
    $data = createExamScenario();
    $secondSubject = Subject::factory()->create(['school_id' => $data['school']->id]);
    $targetExamSubject = ExamSubject::factory()->create([
        'exam_id' => $data['exam']->id,
        'subject_id' => $secondSubject->id,
        'teacher_id' => $data['teacher']->id,
    ]);

    $copied = app(QuestionDuplicationService::class)->duplicateQuestions($data['examSubject'], $targetExamSubject);

    expect($copied)->toBe(3);
    expect($targetExamSubject->questions()->count())->toBe(3);
    expect($targetExamSubject->questions()->first()->copied_from_question_id)->not->toBeNull();
    expect($targetExamSubject->attempts()->count())->toBe(0);
});
