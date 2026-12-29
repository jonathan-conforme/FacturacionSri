<?php

namespace App\Http\Controllers;

use App\Http\Requests\Factura\StoreFacturaRequest;
use App\Models\Comprobante;
use App\Services\CatalogosService;
use App\Services\FacturaService;
use App\Jobs\ProcesarComprobanteSriJob;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FacturaController extends Controller
{
    public function __construct(
        protected FacturaService $facturaService,
        protected CatalogosService $catalogosService,
    ) {}

    /**
     * Muestra la lista de comprobantes generados.
     */
    public function index(Request $request): Response
    {
        $comprobantes = Comprobante::with(['cliente', 'emisor'])
            ->when($request->search, function ($query, $search) {
                $query->where('clave_acceso', 'like', "%{$search}%")
                    ->orWhere('secuencial', 'like', "%{$search}%")
                    ->orWhereHas('cliente', function ($q) use ($search) {
                        $q->where('razon_social', 'like', "%{$search}%")
                            ->orWhere('identificacion', 'like', "%{$search}%");
                    });
            })
            ->when($request->estado, function ($query, $estado) {
                $query->where('estado_sri', $estado);
            })
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Facturas/Index', [
            'comprobantes' => $comprobantes,
            'filters' => $request->Only(['search', 'estado']),
        ]);
    }

    /**
     * Formulario para emitir una nueva factura.
     */
    public function create(): Response
    {
        return Inertia::render('Facturas/Create', $this->catalogosService->obtenerDatosParaFactura());
    }

    /**
     * Almacena y procesa la nueva factura.
     */
    public function store(StoreFacturaRequest $request)
    {
        try {
            $comprobante = $this->facturaService->crearYProcesarFactura($request->validated());

            return redirect()->route('facturas.index')
                ->with('success', 'Factura firmada y enviada a la cola de autorización del SRI..');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'No se pudo completar el proceso: '.$e->getMessage());
        }
    }

   public function reintentarSri(Comprobante $comprobante)
    {
        if ($comprobante->estado_sri === 'AUTORIZADO') {
            return back()->with('info', 'Este comprobante ya se encuentra autorizado.');
        }

        if (! $comprobante->xml_firmado_path || ! Storage::exists($comprobante->xml_firmado_path)) {
            return back()->with('error', 'No se encontró el XML firmado en disco para reintentar este comprobante.');
        }

        $comprobante->update([
            'estado_sri' => 'EN_COLA',
            'mensajes_sri' => null,
        ]);

        ProcesarComprobanteSriJob::dispatch($comprobante);

        return back()->with('info', 'Comprobante enviado nuevamente a la cola del SRI.');
    }
}
