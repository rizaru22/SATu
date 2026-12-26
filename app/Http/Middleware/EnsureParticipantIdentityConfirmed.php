<?php

namespace App\Http\Middleware;

use App\Services\ParticipantAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureParticipantIdentityConfirmed
{
    public function __construct(public ParticipantAuthService $participantAuth) {}

    public function handle(Request $request, Closure $next): Response
    {
        $assignment = $this->participantAuth->currentAssignment();

        if ($assignment === null) {
            return redirect()->route('exam.login');
        }

        if (! $this->participantAuth->hasSelectedExam()) {
            return redirect()->route('exam.select');
        }

        if ($assignment->identity_confirmed_at === null) {
            return redirect()->route('exam.confirm');
        }

        return $next($request);
    }
}
