<?php

namespace App\Http\Middleware;

use App\Services\ParticipantAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureParticipantAuthenticated
{
    public function __construct(public ParticipantAuthService $participantAuth) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->participantAuth->currentAssignment() === null) {
            return redirect()->route('exam.login');
        }

        return $next($request);
    }
}
