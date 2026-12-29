<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGuiaRemisionRequest;
use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\Emisor;
use App\Models\GuiaRemision;
use App\Services\GuiaRemisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuiaRemisionController extends Controller
{
    public function __construct(
        protected GuiaRemisionService $guiaService
    ) {}

    public function index(): Response
    {
        $guias = GuiaRemision::with(['cliente', 'emisor'])
            ->latest()
            ->paginate(15);

        return Inertia::render('GuiasRemision/Index', [
            'guias' => $guias,
        ]);
    }

    public function create(Request $request): Response
    {
        $emisor = Emisor::first();
        $siguienteSecuencial = '000000001';
        $facturaId = $request->query('factura');

        if ($emisor) {
            $ultimo = GuiaRemision::where('emisor_id', $emisor->id)
                ->where('establecimiento', $emisor->codigo_establecimiento ?? '001')
                ->where('punto_emision', $emisor->punto_emision ?? '001')
                ->max('secuencial');

            $siguienteSecuencial = str_pad(((int) $ultimo) + 1, 9, '0', STR_PAD_LEFT);
        }

        $comprobantes = Comprobante::with([
            'cliente:id,razon_social,identificacion,direccion',
            'detalles',
        ])
            ->where('tipo_comprobante', '01')
            ->where('estado_sri', 'AUTORIZADO')
            ->select('id', 'emisor_id', 'establecimiento', 'punto_emision', 'secuencial', 'clave_acceso', 'fecha_emision', 'cliente_id')
            ->latest()
            ->take(50)
            ->get();

        // Si viene ?factura=ID en la URL y no estaba en las últimas 50, la incluimos
        if ($facturaId && ! $comprobantes->contains('id', (int) $facturaId)) {
            $facturaSolicitada = Comprobante::with([
                'cliente:id,razon_social,identificacion,direccion',
                'detalles',
            ])
                ->where('tipo_comprobante', '01')
                ->select('id', 'emisor_id', 'establecimiento', 'punto_emision', 'secuencial', 'clave_acceso', 'fecha_emision', 'cliente_id')
                ->find($facturaId);

            if ($facturaSolicitada) {
                $comprobantes->prepend($facturaSolicitada);
            }
        }

        return Inertia::render('GuiasRemision/Create', [
            'emisores' => Emisor::select('id', 'razon_social', 'ruc', 'codigo_establecimiento', 'punto_emision', 'dir_matriz')->get(),
            'clientes' => Cliente::select('id', 'razon_social', 'identificacion', 'direccion')->get(),
            'siguienteSecuencial' => $siguienteSecuencial,
            'comprobantes' => $comprobantes,
            'facturaId' => $facturaId,
        ]);
    }

    public function store(StoreGuiaRemisionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $guia = $this->guiaService->crearGuia($data);

        return redirect()->route('guias.show', $guia->id)
            ->with('success', 'Guía de remisión registrada correctamente.');
    }

    public function show(GuiaRemision $guia): Response
    {
        $guia->load(['emisor', 'cliente', 'comprobante', 'detalles']);

        return Inertia::render('GuiasRemision/Show', [
            'guia' => $guia,
        ]);
    }

    public function procesarSri(GuiaRemision $guia): RedirectResponse
    {
        if ($guia->estado_sri === 'AUTORIZADO') {
            return back()->with('success', 'Esta Guía de Remisión ya se encuentra autorizada.');
        }

        try {
            $this->guiaService->encolarParaSri($guia);

            return back()->with('info', 'Guía de Remisión enviada a la cola del SRI.');
        } catch (\Throwable $e) {
            return back()->with('error', "Error al encolar la guía: {$e->getMessage()}");
        }
    }
}
