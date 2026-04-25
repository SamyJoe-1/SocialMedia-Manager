<?php

namespace App\Http\Controllers\Api\N8n;

use App\Http\Controllers\Controller;
use App\Models\ActionLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActionResultController extends Controller
{
    /**
     * N8N reports the result of an async action (reply, react, delete, etc.)
     */
    public function store(Request $request): JsonResponse
    {
        $actionId   = $request->input('action_id');
        $success    = $request->boolean('success');
        $resultData = $request->input('result_data', []);

        if (!$actionId) {
            return response()->json(['ok' => true, 'skipped' => 'no action_id']);
        }

        $log = ActionLog::find($actionId);
        if (!$log) {
            return response()->json(['ok' => true, 'skipped' => 'action_log not found']);
        }

        if ($success) {
            $log->markSuccess(is_array($resultData) ? $resultData : []);
        } else {
            $error = $request->input('error', 'Unknown error from N8N');
            $log->markFailed($error, is_array($resultData) ? $resultData : []);
        }

        return response()->json(['ok' => true]);
    }
}
