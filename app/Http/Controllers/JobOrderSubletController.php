<?php

namespace App\Http\Controllers;

use App\Models\JobOrder;
use App\Models\JobOrderSublet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JobOrderSubletController extends Controller
{
    public function store(Request $request, JobOrder $jobOrder)
    {
        if ($this->isLocked($jobOrder)) {
            return redirect()->route('job-orders.show', $jobOrder->id)
                ->with('error', 'Work Order yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $validated = $this->validateSublet($request);
        $pricing = JobOrderSublet::calculatePricing(
            (float) $validated['quantity'],
            (float) $validated['vendor_cost'],
            $validated['markup_type'],
            (float) $validated['markup_value']
        );

        DB::transaction(function () use ($jobOrder, $validated, $pricing) {
            $jobOrder->sublets()->create([
                'supplier_id' => $validated['supplier_id'],
                'service_name' => $validated['service_name'],
                'description' => $validated['description'] ?? null,
                'quantity' => $validated['quantity'],
                'vendor_cost' => $validated['vendor_cost'],
                'vendor_total' => $pricing['vendor_total'],
                'markup_type' => $validated['markup_type'],
                'markup_value' => $validated['markup_value'],
                'selling_price' => $pricing['selling_price'],
                'profit' => $pricing['profit'],
                'status' => $validated['status'] ?? 'pending',
            ]);

            $jobOrder->recalculateTotals();
        });

        return redirect()->route('job-orders.show', $jobOrder->id)
            ->with('success', 'Jasa sublet berhasil ditambahkan.');
    }

    public function update(Request $request, JobOrderSublet $sublet)
    {
        $jobOrder = $sublet->jobOrder;
        if ($this->isLocked($jobOrder)) {
            return redirect()->route('job-orders.show', $jobOrder->id)
                ->with('error', 'Work Order yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        $validated = $this->validateSublet($request);
        $newStatus = $validated['status'] ?? $sublet->status;

        if ($sublet->isBilled()) {
            $financialChanged = (int) $validated['supplier_id'] !== (int) $sublet->supplier_id
                || abs((float) $validated['quantity'] - (float) $sublet->quantity) > 0.001
                || abs((float) $validated['vendor_cost'] - (float) $sublet->vendor_cost) > 0.001
                || ($newStatus === 'cancelled' && $sublet->status !== 'cancelled');

            if ($financialChanged) {
                return redirect()->back()
                    ->with('error', 'Jasa sublet sudah ditagihkan ke vendor. Vendor, qty, harga modal, dan pembatalan tidak dapat diubah sebelum tagihan dihapus.');
            }
        }

        $pricing = JobOrderSublet::calculatePricing(
            (float) $validated['quantity'],
            (float) $validated['vendor_cost'],
            $validated['markup_type'],
            (float) $validated['markup_value']
        );

        DB::transaction(function () use ($sublet, $jobOrder, $validated, $pricing, $newStatus) {
            $sublet->update([
                'supplier_id' => $validated['supplier_id'],
                'service_name' => $validated['service_name'],
                'description' => $validated['description'] ?? null,
                'quantity' => $validated['quantity'],
                'vendor_cost' => $validated['vendor_cost'],
                'vendor_total' => $pricing['vendor_total'],
                'markup_type' => $validated['markup_type'],
                'markup_value' => $validated['markup_value'],
                'selling_price' => $pricing['selling_price'],
                'profit' => $pricing['profit'],
                'status' => $newStatus,
            ]);

            $jobOrder->recalculateTotals();
        });

        return redirect()->route('job-orders.show', $jobOrder->id)
            ->with('success', 'Jasa sublet berhasil diperbarui.');
    }

    public function destroy(JobOrderSublet $sublet)
    {
        $jobOrder = $sublet->jobOrder;
        if ($this->isLocked($jobOrder)) {
            return redirect()->route('job-orders.show', $jobOrder->id)
                ->with('error', 'Work Order yang sudah selesai atau dibatalkan tidak dapat diubah.');
        }

        if ($sublet->isBilled()) {
            return redirect()->back()
                ->with('error', 'Jasa sublet yang sudah ditagihkan ke vendor tidak dapat dihapus.');
        }

        DB::transaction(function () use ($sublet, $jobOrder) {
            $sublet->delete();
            $jobOrder->recalculateTotals();
        });

        return redirect()->route('job-orders.show', $jobOrder->id)
            ->with('success', 'Jasa sublet berhasil dihapus.');
    }

    private function validateSublet(Request $request): array
    {
        return $request->validate([
            'supplier_id' => [
                'required',
                Rule::exists('suppliers', 'id')->whereIn('type', ['sublet', 'both']),
            ],
            'service_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'quantity' => 'required|numeric|gt:0',
            'vendor_cost' => 'required|numeric|min:0',
            'markup_type' => 'required|in:nominal,percentage',
            'markup_value' => 'required|numeric|min:0',
            'status' => 'nullable|in:pending,in_progress,completed,cancelled',
        ], [
            'supplier_id.exists' => 'Vendor sublet harus bertipe Vendor Sublet atau Keduanya.',
        ]);
    }

    private function isLocked(JobOrder $jobOrder): bool
    {
        return in_array($jobOrder->status, ['completed', 'cancelled'], true);
    }
}
