<?php

namespace App\Http\Controllers;

use App\Services\MessageService;
use Illuminate\Http\JsonResponse;

/**
 * GET /up — whether the application answers.
 *
 * Replaces Laravel's default health page, an HTML document that loads a
 * script from a CDN without integrity check: the OWASP ZAP scan flagged the
 * missing content policy, the missing SRI and the third-party script on it.
 */
class HealthController extends Controller
{
    public function show(): JsonResponse
    {
        return MessageService::success('Aplicação no ar.', ['status' => 'up']);
    }
}
