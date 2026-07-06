<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SmsMessage;
use App\Models\SmsTemplate;
use Illuminate\Http\Request;

class SmsController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = SmsMessage::where('company_id', $companyId);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('recipient_name', 'like', "%{$search}%")
                  ->orWhere('recipient_phone', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        $messages = $query->latest('created_at')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($messages);
    }

    public function send(Request $request)
    {
        $validated = $request->validate([
            'recipient_name' => 'nullable|string|max:255',
            'recipient_phone' => 'required|string|max:20',
            'message' => 'required|string|max:1000',
            'type' => 'nullable|string|max:50',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['status'] = 'pending';

        $sms = SmsMessage::create($validated);

        // In a real implementation, dispatch a job to send the SMS
        // For now, mark as sent
        $sms->update(['status' => 'sent', 'sent_at' => now()]);

        return $this->successResponse($sms, 'SMS sent successfully', 201);
    }

    public function show($id)
    {
        $sms = SmsMessage::where('company_id', auth()->user()->company_id)->findOrFail($id);

        return $this->successResponse($sms);
    }
}
