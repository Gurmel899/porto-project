<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordEventRequest;
use App\Services\AnalyticsRecorder;
use Illuminate\Http\Response;

class RecordEventController extends Controller
{
    public function __invoke(RecordEventRequest $request, AnalyticsRecorder $recorder): Response
    {
        $recorder->record($request, $request->validated('event'), $request->validated('target'), $request->validated('source'));

        return response()->noContent();
    }
}
