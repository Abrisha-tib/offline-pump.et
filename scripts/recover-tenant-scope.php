<?php
/**
 * Recovery script: re-add tenant scoping to controllers after revert.
 */

$controllers = [
    __DIR__ . '/../app/Http/Controllers/Admin/MeterReadingController.php',
    __DIR__ . '/../app/Http/Controllers/Admin/MiscChargeController.php',
];

foreach ($controllers as $path) {
    $content = file_get_contents($path);
    $original = $content;

    // --- MeterReadingController replacements ---
    if (str_contains($path, 'MeterReadingController')) {
        // index
        $content = str_replace(
            "        \$readings = MeterReading::query()\n            ->with(['customer', 'reader', 'bill'])",
            "        \$tenantId = Tenant::id();\n        \$readings = MeterReading::query()\n            ->with(['customer', 'reader', 'bill'])\n            ->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))",
            $content
        );

        // checkHasReadings
        $content = str_replace(
            "    public function checkHasReadings(int \$customer)\n    {\n        \$customerRecord = Customer::find(\$customer);",
            "    public function checkHasReadings(int \$customer)\n    {\n        \$tenantId = Tenant::id();\n        \$customerRecord = Customer::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->find(\$customer);",
            $content
        );

        // create
        $content = str_replace(
            "    public function create()\n    {\n        \$customers = Customer::query()\n            ->where('status', 'active')",
            "    public function create()\n    {\n        \$tenantId = Tenant::id();\n        \$customers = Customer::query()\n            ->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))\n            ->where('status', 'active')",
            $content
        );

        // store - customer_id lookup
        $content = str_replace(
            "        \$customer = null;\n        if (\$request->filled('customer_id')) {\n            \$customer = Customer::find(\$request->customer_id);\n        }",
            "        \$customer = null;\n        \$tenantId = Tenant::id();\n        if (\$request->filled('customer_id')) {\n            \$customer = Customer::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->find(\$request->customer_id);\n        }",
            $content
        );

        // store - findOrFail customer
        $content = str_replace(
            "        \$customer = Customer::findOrFail(\$data['customer_id']);\n\n        // Validate current reading is not less than previous reading",
            "        \$customer = Customer::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$data['customer_id']);\n\n        // Validate current reading is not less than previous reading",
            $content
        );

        // store - duplicate check
        $content = str_replace(
            "        \$existing = MeterReading::query()\n            ->where('customer_id', \$data['customer_id'])",
            "        \$existing = MeterReading::query()\n            ->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))\n            ->where('customer_id', \$data['customer_id'])",
            $content
        );

        // edit
        $content = str_replace(
            "    public function edit(int \$id)\n    {\n        \$reading = MeterReading::with('customer')->findOrFail(\$id);",
            "    public function edit(int \$id)\n    {\n        \$tenantId = Tenant::id();\n        \$reading = MeterReading::with('customer')->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );

        // edit - customers list
        $content = str_replace(
            "        \$customers = Customer::query()\n            ->where('status', 'active')\n            ->orderBy('name')\n            ->get();\n\n        \$customersJson",
            "        \$customers = Customer::query()\n            ->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))\n            ->where('status', 'active')\n            ->orderBy('name')\n            ->get();\n\n        \$customersJson",
            $content
        );

        // update
        $content = str_replace(
            "    public function update(Request \$request, int \$id)\n    {\n        \$reading = MeterReading::findOrFail(\$id);",
            "    public function update(Request \$request, int \$id)\n    {\n        \$tenantId = Tenant::id();\n        \$reading = MeterReading::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );

        // update - customer findOrFail
        $content = str_replace(
            "\$customer = Customer::findOrFail(\$data['customer_id']);\n\n        // Check for duplicate in the same billing month (excluding current reading)",
            "\$customer = Customer::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$data['customer_id']);\n\n        // Check for duplicate in the same billing month (excluding current reading)",
            $content
        );

        // show
        $content = str_replace(
            "    public function show(int \$id)\n    {\n        \$reading = MeterReading::with(['customer', 'reader'])->findOrFail(\$id);\n        \$history = MeterReading::where('customer_id', \$reading->customer_id)",
            "    public function show(int \$id)\n    {\n        \$tenantId = Tenant::id();\n        \$reading = MeterReading::with(['customer', 'reader'])->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);\n        \$history = MeterReading::where('customer_id', \$reading->customer_id)\n            ->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))",
            $content
        );

        // approve
        $content = str_replace(
            "    public function approve(Request \$request, int \$id)\n    {\n        \$reading = MeterReading::findOrFail(\$id);",
            "    public function approve(Request \$request, int \$id)\n    {\n        \$tenantId = Tenant::id();\n        \$reading = MeterReading::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );

        // generateBill
        $content = str_replace(
            "    public function generateBill(Request \$request, int \$id)\n    {\n        \$reading = MeterReading::findOrFail(\$id);",
            "    public function generateBill(Request \$request, int \$id)\n    {\n        \$tenantId = Tenant::id();\n        \$reading = MeterReading::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );

        // bulkGenerateBills
        $content = str_replace(
            "                \$reading = MeterReading::find(\$readingId);",
            "                \$reading = MeterReading::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->find(\$readingId);",
            $content
        );

        // unbilled
        $content = str_replace(
            "        \$readings = MeterReading::query()\n            ->with(['customer'])\n            ->where('status', MeterReading::STATUS_PENDING)",
            "        \$tenantId = Tenant::id();\n        \$readings = MeterReading::query()\n            ->with(['customer'])\n            ->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))\n            ->where('status', MeterReading::STATUS_PENDING)",
            $content
        );

        // unlinkFromBill
        $content = str_replace(
            "    public function unlinkFromBill(Request \$request, int \$id)\n    {\n        \$reading = MeterReading::findOrFail(\$id);",
            "    public function unlinkFromBill(Request \$request, int \$id)\n    {\n        \$tenantId = Tenant::id();\n        \$reading = MeterReading::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );

        // destroy
        $content = str_replace(
            "    public function destroy(int \$id)\n    {\n        \$reading = MeterReading::findOrFail(\$id);",
            "    public function destroy(int \$id)\n    {\n        \$tenantId = Tenant::id();\n        \$reading = MeterReading::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );
    }

    // --- MiscChargeController replacements ---
    if (str_contains($path, 'MiscChargeController')) {
        // index
        $content = str_replace(
            "        \$charges = MiscCharge::with(['customer', 'chargedBy', 'payment'])\n            ->when(\$request->filled('status')",
            "        \$tenantId = Tenant::id();\n        \$charges = MiscCharge::with(['customer', 'chargedBy', 'payment'])\n            ->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))\n            ->when(\$request->filled('status')",
            $content
        );

        // show
        $content = str_replace(
            "    public function show(int \$id): View\n    {\n        \$charge = MiscCharge::with(['customer', 'chargedBy', 'payment'])\n            ->findOrFail(\$id);",
            "    public function show(int \$id): View\n    {\n        \$tenantId = Tenant::id();\n        \$charge = MiscCharge::with(['customer', 'chargedBy', 'payment'])\n            ->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))\n            ->findOrFail(\$id);",
            $content
        );

        // edit
        $content = str_replace(
            "    public function edit(int \$id): View|RedirectResponse\n    {\n        \$charge = MiscCharge::with('customer')->findOrFail(\$id);",
            "    public function edit(int \$id): View|RedirectResponse\n    {\n        \$tenantId = Tenant::id();\n        \$charge = MiscCharge::with('customer')->when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );

        // update
        $content = str_replace(
            "    public function update(Request \$request, int \$id): RedirectResponse\n    {\n        \$charge = MiscCharge::findOrFail(\$id);",
            "    public function update(Request \$request, int \$id): RedirectResponse\n    {\n        \$tenantId = Tenant::id();\n        \$charge = MiscCharge::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );

        // void
        $content = str_replace(
            "    public function void(Request \$request, int \$id): RedirectResponse\n    {\n        \$charge = MiscCharge::findOrFail(\$id);",
            "    public function void(Request \$request, int \$id): RedirectResponse\n    {\n        \$tenantId = Tenant::id();\n        \$charge = MiscCharge::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );

        // initiatePayment
        $content = str_replace(
            "    public function initiatePayment(Request \$request, int \$id): RedirectResponse\n    {\n        \$charge = MiscCharge::findOrFail(\$id);",
            "    public function initiatePayment(Request \$request, int \$id): RedirectResponse\n    {\n        \$tenantId = Tenant::id();\n        \$charge = MiscCharge::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );

        // cancel
        $content = str_replace(
            "    public function cancel(Request \$request, int \$id): RedirectResponse\n    {\n        \$charge = MiscCharge::findOrFail(\$id);",
            "    public function cancel(Request \$request, int \$id): RedirectResponse\n    {\n        \$tenantId = Tenant::id();\n        \$charge = MiscCharge::when(\$tenantId, fn (\$q) => \$q->where('biller_id', \$tenantId))->findOrFail(\$id);",
            $content
        );
    }

    if ($content !== $original) {
        file_put_contents($path, $content);
        echo "Updated: " . basename($path) . "\n";
    } else {
        echo "No changes: " . basename($path) . "\n";
    }
}

echo "Done.\n";
