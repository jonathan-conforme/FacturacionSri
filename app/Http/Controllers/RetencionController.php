<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRetencionRequest;
use App\Services\RetencionService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class RetencionController extends Controller
{
    public function __construct(protected RetencionService $retencionService) {}

    public function index(): Response
    {
        return Inertia::render('Retenciones/Index', [
            'retenciones' => $this->retencionService->listarPaginado(10),
        ]);
    }

    public function create(Request $request): Response
    {
        $facturaId = $request->filled('factura_id')
            ? (int) $request->query('factura_id')
            : null;

        return Inertia::render(
            'Retenciones/Create',
            $this->retencionService->obtenerDatosFormulario($facturaId)
        );
    }

    public function store(StoreRetencionRequest $request): RedirectResponse
    {
        $comprobante = $this->retencionService->crear($request->validated());

        $mensaje = $this->retencionService->construirMensajeResultado($comprobante);

        return redirect()
            ->route('retenciones.index')
            ->with($mensaje['type'], $mensaje['text']);
    }

}
