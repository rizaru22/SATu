<?php

namespace App\Livewire\Exam;

use App\Services\ParticipantAuthService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Login extends Component
{
    public string $username = '';

    public string $password = '';

    public function mount(ParticipantAuthService $participantAuth): void
    {
        $existing = $participantAuth->currentAssignment();

        if ($existing !== null) {
            if (! $participantAuth->hasSelectedExam()) {
                $this->redirectRoute('exam.select');
            } elseif ($existing->identity_confirmed_at !== null) {
                $this->redirectRoute('exam.home');
            } else {
                $this->redirectRoute('exam.confirm');
            }
        }
    }

    public function submit(ParticipantAuthService $participantAuth): void
    {
        $this->username = trim($this->username);

        $this->validate([
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        try {
            $participantAuth->authenticate(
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

        $this->redirectRoute('exam.select');
    }

    public function render(): View
    {
        return view('livewire.exam.login')
            ->layout('layouts.exam', ['title' => 'Masuk Peserta']);
    }
}
