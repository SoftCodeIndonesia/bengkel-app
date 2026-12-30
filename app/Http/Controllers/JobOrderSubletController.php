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
        $pricingData = $this->computePricingPayload($request, $validated);

        DB::transaction(function () use ($jobOrder, $validated, $pricingData) {
            $jobOrder->sublets()->create([
                'supplier_id' => $validated['supplier_id'],
                'product_id' => $validated['product_id'] ?? null,
                'service_name' => $validated['service_name'],
                'description' => $validated['description'] ?? null,
                'quantity' => $validated['quantity'],
                'vendor_cost' => $validated['vendor_cost'],
                'vendor_total' => $pricingData['vendor_total'],
                'markup_type' => $pricingData['markup_type'],
                'markup_value' => $pricingData['markup_value'],
                'selling_price' => $pricingData['selling_price'],
                'profit' => $pricingData['profit'],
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

        $pricingData = $this->computePricingPayload($request, $validated);

        DB::transaction(function () use ($sublet, $jobOrder, $validated, $pricingData, $newStatus) {
            $sublet->update([
                'supplier_id' => $validated['supplier_id'],
                'product_id' => $validated['product_id'] ?? $sublet->product_id,
                'service_name' => $validated['service_name'],
                'description' => $validated['description'] ?? null,
                'quantity' => $validated['quantity'],
                'vendor_cost' => $validated['vendor_cost'],
                'vendor_total' => $pricingData['vendor_total'],
                'markup_type' => $pricingData['markup_type'],
                'markup_value' => $pricingData['markup_value'],
                'selling_price' => $pricingData['selling_price'],
                'profit' => $pricingData['profit'],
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
        $hasDirectSellingPrice = $request->has('unit_selling_price')
            && $request->input('unit_selling_price') !== null
            && $request->input('unit_selling_price') !== '';

        $rules = [
            'supplier_id' => [
                'required',
                Rule::exists('suppliers', 'id')->whereIn('type', ['sublet', 'both']),
            ],
            'product_id' => 'nullable|exists:products,id',
            'service_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'quantity' => 'required|numeric|gt:0',
            'vendor_cost' => 'required|numeric|min:0',
            'status' => 'nullable|in:pending,in_progress,completed,cancelled',
        ];

        if ($hasDirectSellingPrice) {
            $rules['unit_selling_price'] = 'required|numeric|min:0';
            $rules['markup_type'] = 'nullable|in:nominal,percentage';
            $rules['markup_value'] = 'nullable|numeric|min:0';
        } else {
            $rules['markup_type'] = 'required|in:nominal,percentage';
            $rules['markup_value'] = 'required|numeric|min:0';
        }

        return $request->validate($rules, [
            'supplier_id.exists' => 'Vendor sublet harus bertipe Vendor Sublet atau Keduanya.',
        ]);
    }

    private function computePricingPayload(Request $request, array $validated): array
    {
        $hasDirectSellingPrice = $request->has('unit_selling_price')
            && $request->input('unit_selling_price') !== null
            && $request->input('unit_selling_price') !== '';

        $qty = (float) $validated['quantity'];
        $vendorCost = (float) $validated['vendor_cost'];

        if ($hasDirectSellingPrice) {
            $unitSellingPrice = (float) $validated['unit_selling_price'];
            $vendorTotal = round($qty * $vendorCost, 2);
            $sellingPrice = round($qty * $unitSellingPrice, 2);
            $profit = round($sellingPrice - $vendorTotal, 2);

            return [
                'vendor_total' => $vendorTotal,
                'selling_price' => $sellingPrice,
                'profit' => $profit,
                'markup_type' => 'nominal',
                'markup_value' => $profit,
            ];
        }

        $pricing = JobOrderSublet::calculatePricing(
            $qty,
            $vendorCost,
            $validated['markup_type'],
            (float) $validated['markup_value']
        );

        return array_merge($pricing, [
            'markup_type' => $validated['markup_type'],
            'markup_value' => (float) $validated['markup_value'],
        ]);
    }

    private function isLocked(JobOrder $jobOrder): bool
    {
        return in_array($jobOrder->status, ['completed', 'cancelled'], true);
    }
}
