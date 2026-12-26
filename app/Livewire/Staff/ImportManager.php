<?php

namespace App\Livewire\Staff;

use App\Enums\ImportEntityType;
use App\Models\ImportBatch;
use App\Models\School;
use App\Models\User;
use App\Services\CsvImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class ImportManager extends Component
{
    use WithFileUploads;

    public ?int $schoolId = null;

    public string $entityType = 'students';

    public ?TemporaryUploadedFile $csvFile = null;

    public ?int $previewBatchId = null;

    /** @var list<array<string, string>> */
    public array $previewValidRows = [];

    /** @var list<array{row_number: int, row_code: string|null, message: string}> */
    public array $previewErrors = [];

    public function mount(): void
    {
        $this->authorizeAdmin();
        $this->schoolId = auth()->user()->school_id ?? School::query()->value('id');
    }

    public function downloadTemplate()
    {
        $this->authorizeAdmin();

        $type = ImportEntityType::tryFrom($this->entityType);

        abort_if($type === null, 404);

        $headers = $type->expectedHeaders();
        $fileName = 'template-satu-'.$type->value.'.csv';

        return response()->streamDownload(function () use ($headers): void {
            $output = fopen('php://output', 'w');

            // UTF-8 BOM helps spreadsheet applications detect the encoding.
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers);

            fclose($output);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function preview(CsvImportService $importService): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'schoolId' => ['required', 'exists:schools,id'],
            'entityType' => ['required', 'in:students,staff,classes,subjects'],
            'csvFile' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        /** @var User $actor */
        $actor = auth()->user();
        $school = School::query()->findOrFail($this->schoolId);
        $type = ImportEntityType::from($this->entityType);

        if ($this->csvFile === null) {
            return;
        }

        $content = (string) file_get_contents($this->csvFile->getRealPath());

        try {
            $result = $importService->validateAndPreview(
                school: $school,
                entityType: $type,
                fileName: $this->csvFile->getClientOriginalName(),
                csvContent: $content,
                actor: $actor,
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->previewBatchId = $result['batch']->id;
        $this->previewValidRows = $result['valid_rows'];
        $this->previewErrors = $result['errors'];
    }

    public function commit(CsvImportService $importService): void
    {
        $this->authorizeAdmin();

        if ($this->previewBatchId === null) {
            return;
        }

        /** @var User $actor */
        $actor = auth()->user();
        $batch = ImportBatch::query()->findOrFail($this->previewBatchId);

        try {
            $importService->commitBatch($batch, $this->previewValidRows, $actor);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        $this->reset(['csvFile', 'previewBatchId', 'previewValidRows', 'previewErrors']);
        session()->flash('import_notice', 'Impor CSV berhasil dikonfirmasi dan disimpan.');
    }

    public function render(): View
    {
        $this->authorizeAdmin();

        $selectedType = ImportEntityType::tryFrom($this->entityType) ?? ImportEntityType::Students;

        return view('livewire.staff.import-manager', [
            'schools' => School::query()->orderBy('name')->get(),
            'entityTypes' => ImportEntityType::cases(),
            'expectedHeaders' => $selectedType->expectedHeaders(),
            'batches' => ImportBatch::query()->with(['school', 'creator'])->latest()->limit(15)->get(),
        ])->layout('layouts.staff', ['title' => 'Impor CSV UTF-8']);
    }

    protected function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->isAdmin(), 403);
    }
}
