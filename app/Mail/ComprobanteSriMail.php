<?php

namespace App\Mail;

use App\Models\Comprobante;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ComprobanteSriMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Comprobante $comprobante,
        public string $disk,
        public string $pdfPath,
        public string $xmlPath,
    ) {}

    public function envelope(): Envelope
    {
        $emisor = $this->comprobante->emisor;
        $numero = "{$this->comprobante->establecimiento}-{$this->comprobante->punto_emision}-{$this->comprobante->secuencial}";

        return new Envelope(
            subject: "Comprobante electrónico {$numero} - {$emisor->razon_social}",
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.comprobante_sri_text',
        );
    }

    public function attachments(): array
    {
        $clave = $this->comprobante->clave_acceso;

        return [
            Attachment::fromStorageDisk($this->disk, $this->pdfPath)
                ->as("RIDE_{$clave}.pdf")
                ->withMime('application/pdf'),
            Attachment::fromStorageDisk($this->disk, $this->xmlPath)
                ->as("{$clave}.xml")
                ->withMime('application/xml'),
        ];
    }
}
