<?php

namespace App\Jobs;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class GenerateInvoicePdf implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $invoiceId;

    public function __construct(int $invoiceId)
    {
        $this->invoiceId = $invoiceId;
    }

    public function handle()
    {
        $invoice = Invoice::find($this->invoiceId);
        if (!$invoice) return;
        $html = view('invoices.template', ['invoice' => $invoice])->render();
        $pdf = Pdf::loadHTML($html);
        $content = $pdf->output();
        $path = "invoices/{$invoice->tenant_id}/{$invoice->id}.pdf";
        Storage::put($path, $content);
        $invoice->update(['pdf_path' => $path]);
    }
}