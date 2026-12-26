<?php

namespace App\Livewire\Exam;

use App\Services\ParticipantAuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Login extends Component
{
    public string $examCode = '';

    public string $username = '';

    public string $password = '';

    public function mount(ParticipantAuthService $participantAuth): void
    {
        $existing = $participantAuth->currentAssignment();

        if ($existing !== null) {
            if ($existing->identity_confirmed_at !== null) {
                $this->redirectRoute('exam.home');
            } else {
                $this->redirectRoute('exam.confirm');
            }
        }
    }

    public function submit(ParticipantAuthService $participantAuth): void
    {
        $this->examCode = Str::upper(trim($this->examCode));
        $this->username = trim($this->username);

        $this->validate([
            'examCode' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        try {
            $assignment = $participantAuth->authenticate(
                examCode: $this->examCode,
                username: $this->username,
                password: $this->password,
                ip: (string) request()->ip(),
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->addError($field, $message);
                }
            }

            return;
        }

        if ($assignment->identity_confirmed_at !== null) {
            $this->redirectRoute('exam.home');

            return;
        }

        $this->redirectRoute('exam.confirm');
    }

    public function render(): View
    {
        return view('livewire.exam.login')
            ->layout('layouts.exam', ['title' => 'Masuk Peserta']);
    }
}
