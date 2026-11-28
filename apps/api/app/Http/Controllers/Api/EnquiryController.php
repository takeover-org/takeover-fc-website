<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\EnquiryAcknowledged;
use App\Mail\EnquiryReceived;
use App\Models\Enquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * The website's enquiry forms post here. Order matters: check, store, then
 * email. A mail failure is logged and the visitor still gets a success,
 * because the enquiry is safe in the panel.
 */
class EnquiryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Honeypot: a field people never see. Bots fill it; pretend success.
        if (filled($request->input('website'))) {
            return response()->json(['received' => true], 201);
        }

        $data = $request->validate([
            'type' => ['required', Rule::in(Enquiry::TYPES)],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'organisation' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            'consent' => ['accepted'],
            'page' => ['nullable', 'string', 'max:255'],
        ]);

        $enquiry = Enquiry::create([
            'type' => $data['type'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'organisation' => $data['organisation'] ?? null,
            'message' => $data['message'],
            'routed_to' => Enquiry::inboxFor($data['type']),
            'consent_at' => now(),
            'source_page' => $data['page'] ?? null,
        ]);

        $this->send($enquiry, fn () => Mail::to($enquiry->routed_to)->send(new EnquiryReceived($enquiry)), 'notified_at');
        $this->send($enquiry, fn () => Mail::to($enquiry->email, $enquiry->name)->send(new EnquiryAcknowledged($enquiry)), 'acknowledged_at');

        return response()->json(['received' => true, 'replyTo' => $enquiry->routed_to], 201);
    }

    private function send(Enquiry $enquiry, \Closure $mail, string $stamp): void
    {
        try {
            $mail();
            $enquiry->forceFill([$stamp => now()])->save();
        } catch (\Throwable $e) {
            // No personal details in the log: the id is enough to find it.
            Log::warning('Enquiry email failed', ['enquiry' => $enquiry->id, 'step' => $stamp, 'error' => $e->getMessage()]);
        }
    }
}
