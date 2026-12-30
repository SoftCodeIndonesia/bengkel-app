<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\ReminderWebhookService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReminderController extends Controller
{
    public function index()
    {
        $invoices = Invoice::with(['customer', 'jobOrder.customerVehicle.customer', 'jobOrder.customerVehicle.vehicle'])
            ->where('tipe', 'services')
            ->where('status', 'paid')
            ->whereHas('jobOrder')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('reminders.index', compact('invoices'));
    }

    public function send(Request $request, ReminderWebhookService $webhook)
    {
        $validated = $request->validate([
            'invoice_ids' => ['required', 'array', 'min:1', 'max:100'],
            'invoice_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('invoices', 'id')
                    ->where('tipe', 'services')
                    ->where('status', 'paid')
                    ->whereNull('deleted_at'),
            ],
            'queue_type' => ['required', 'in:after_service,reminder,all'],
        ], [
            'invoice_ids.required' => 'Pilih minimal satu Invoice.',
            'invoice_ids.max' => 'Maksimal 100 Invoice dapat dikirim sekaligus.',
        ]);

        $invoices = Invoice::with(['customer', 'jobOrder.customerVehicle.customer', 'jobOrder.customerVehicle.vehicle'])
            ->where('tipe', 'services')
            ->where('status', 'paid')
            ->whereHas('jobOrder')
            ->whereIn('id', $validated['invoice_ids'])
            ->get();

        if ($invoices->isEmpty()) {
            return redirect()->route('reminders.index')
                ->with('error', 'Tidak ada Invoice Service yang valid untuk dikirim.');
        }

        $types = match ($validated['queue_type']) {
            'after_service' => ['After Service'],
            'reminder' => ['Reminder'],
            'all' => ['All'],
        };

        $sent = 0;
        foreach ($types as $type) {
            if ($webhook->sendInvoices($invoices, $type)) {
                $sent++;
            }
        }

        $failed = count($types) - $sent;
        $message = "{$sent} antrean berhasil dikirim ke webhook.";
        if ($failed > 0) {
            $message .= " {$failed} antrean gagal dikirim; periksa log aplikasi.";
        }

        return redirect()->route('reminders.index')
            ->with($sent > 0 ? 'success' : 'error', $message)
            ->with('reminder_queue_sent', true);
    }
}
