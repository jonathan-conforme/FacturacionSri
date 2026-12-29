import React, { useState, useEffect } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, Link } from '@inertiajs/react';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import { Badge } from '@/Components/ui/badge';
import { Card } from '@/Components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';

import {
    AlertCircle,
    CalendarDays,
    ChevronDown,
    CircleDollarSign,
    FileMinus,
    FilePlus,
    FileText,
    Filter,
    Hash,
    Inbox,
    Loader2,
    RefreshCw,
    RotateCcw,
    Search,
    ShieldCheck,
    Truck,
    UserRound,
    Wrench,
} from 'lucide-react';

const Th = ({ icon: Icon, children, center = false }) => (
    <TableHead className="h-12 px-4 text-xs font-semibold uppercase tracking-wider text-primary-foreground">
        <span className={`inline-flex items-center gap-2 ${center ? 'w-full justify-center' : ''}`}>
            <Icon className="size-4 text-border" />
            {children}
        </span>
    </TableHead>
);

/* Tooltip ligero y accesible sin dependencias externas */
const ActionTooltip = ({ label, children }) => (
    <div className="group/tip relative inline-flex">
        {children}
        <span
            role="tooltip"
            className="pointer-events-none absolute -top-9 left-1/2 z-30 -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2.5 py-1 text-[11px] font-medium text-white opacity-0 shadow-md transition-all duration-150 group-hover/tip:-top-10 group-hover/tip:opacity-100"
        >
            {label}
            <span className="absolute -bottom-1 left-1/2 size-2 -translate-x-1/2 rotate-45 bg-slate-900" />
        </span>
    </div>
);

export default function Index({ comprobantes, filters }) {
    const [loadingId, setLoadingId] = useState(null);
    const [intentosPolling, setIntentosPolling] = useState(0);
    const MAX_INTENTOS = 12;

    const hayPendientes = comprobantes.data.some((c) =>
        ['EN_COLA', 'CREADO', 'RECIBIDA', 'PENDIENTE'].includes(c.estado_sri)
    );

    useEffect(() => {
        if (!hayPendientes) setIntentosPolling(0);
    }, [hayPendientes]);

    useEffect(() => {
        if (!hayPendientes || intentosPolling >= MAX_INTENTOS) return;

        const interval = setInterval(() => {
            if (document.hidden) return;
            setIntentosPolling((prev) => prev + 1);
            router.reload({
                only: ['comprobantes'],
                preserveState: true,
                preserveScroll: true,
            });
        }, 5000);

        return () => clearInterval(interval);
    }, [hayPendientes, intentosPolling]);

    const [search, setSearch] = useState(filters.search || '');
    const [estado, setEstado] = useState(filters.estado || '');

    const obtenerMensajes = (mensajesRaw) => {
        if (!mensajesRaw) return [];
        try {
            const parsed = JSON.parse(mensajesRaw);
            return Array.isArray(parsed) ? parsed : [parsed];
        } catch {
            return [mensajesRaw];
        }
    };

    const handleFilter = (e) => {
        e.preventDefault();
        router.get(route('facturas.index'), { search, estado }, { preserveState: true });
    };

    const handleReintentarSri = (id) => {
        setLoadingId(id);
        setIntentosPolling(0);
        router.post(
            route('comprobantes.reintentarSri', id),
            {},
            { onFinish: () => setLoadingId(null) }
        );
    };

    const obtenerHora = (createdAt) => {
        if (!createdAt) return '';
        const fecha = new Date(createdAt);
        return fecha.toLocaleTimeString('es-EC', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true,
        });
    };

    const getEstadoBadge = (estadoSri) => {
        const styles = {
            AUTORIZADO: 'border-emerald-600/30 bg-emerald-50 text-emerald-700',
            DEVUELTA: 'border-destructive/40 bg-destructive/10 text-destructive',
            RECIBIDA: 'border-amber-500/40 bg-amber-50 text-amber-700',
            EN_COLA: 'border-amber-500/40 bg-amber-50 text-amber-700',
            CREADO: 'border-border bg-secondary text-primary',
            NO_AUTORIZADO: 'border-destructive/40 bg-destructive/10 text-destructive',
            'NO AUTORIZADO': 'border-destructive/40 bg-destructive/10 text-destructive',
            ERROR: 'border-destructive/40 bg-destructive/10 text-destructive',
            PENDIENTE: 'border-amber-500/40 bg-amber-50 text-amber-700',
        };
        const enProceso = ['EN_COLA', 'RECIBIDA'].includes(estadoSri);
        return (
            <Badge variant="outline" className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ${styles[estadoSri] || styles.CREADO}`}>
                {enProceso && <Loader2 className="size-3 animate-spin" />}
                {estadoSri || 'PENDIENTE'}
            </Badge>
        );
    };

    const getTipoBadge = (tipo) => {
        const tipos = {
            '01': { label: 'Factura', style: 'border-blue-500/40 bg-blue-500/10 text-blue-700' },
            '04': { label: 'Nota Crédito', style: 'border-purple-500/40 bg-purple-500/10 text-purple-700' },
            '05': { label: 'Nota Débito', style: 'border-amber-500/40 bg-amber-500/10 text-amber-700' },
            '07': { label: 'Retenciones', style: 'border-smerald-500/40 bg-green-500/10 text-smerald-700' },
        };
        const config = tipos[tipo] || { label: `Cod. ${tipo}`, style: 'border-border bg-secondary text-primary' };

        return (
            <Badge variant="outline" className={`rounded-md px-2 py-0.5 text-xs font-semibold ${config.style}`}>
                {config.label}
            </Badge>
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <div className="flex items-center gap-3">
                        <span className="grid size-10 place-items-center rounded-xl bg-secondary text-primary">
                            <FileText className="size-5" />
                        </span>
                        <h2 className="text-xl font-semibold text-primary">Comprobantes Electrónicos</h2>
                    </div>

                    {hayPendientes && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => {
                                setIntentosPolling(0);
                                router.reload({ only: ['comprobantes'], preserveState: true, preserveScroll: true });
                            }}
                            className="gap-2 text-primary"
                        >
                            <RefreshCw className={`size-4 ${intentosPolling < MAX_INTENTOS ? 'animate-spin' : ''}`} />
                            {intentosPolling >= MAX_INTENTOS ? 'Consultar estado' : 'Sincronizando...'}
                        </Button>
                    )}
                </div>
            }
        >
            <Head title="Comprobantes" />

            <div className="min-h-screen bg-secondary/40 py-10">
                <div className="mx-auto max-w-7xl sm:px-6 lg:px-8">
                    <Card className="gap-0 overflow-hidden border-border/60 py-0 shadow-sm">

                        {/* FILTROS DE BÚSQUEDA */}
                        <form onSubmit={handleFilter} className="flex flex-wrap items-center gap-3 border-b border-border/40 p-4">
                            <div className="relative w-full sm:w-80">
                                <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                <Input
                                    type="text"
                                    placeholder="Buscar por cliente, RUC o clave..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    className="bg-secondary/40 pl-9 text-primary"
                                />
                            </div>

                            <div className="relative">
                                <Filter className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                                <select
                                    value={estado}
                                    onChange={(e) => setEstado(e.target.value)}
                                    className="h-9 appearance-none rounded-md border border-input bg-secondary/40 pl-9 pr-9 text-sm text-primary shadow-xs outline-none transition focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                >
                                    <option value="">Todos los estados</option>
                                    <option value="EN_COLA">EN COLA</option>
                                    <option value="AUTORIZADO">AUTORIZADO</option>
                                    <option value="DEVUELTA">DEVUELTA</option>
                                    <option value="NO_AUTORIZADO">NO AUTORIZADO</option>
                                    <option value="ERROR">ERROR</option>
                                </select>
                                <ChevronDown className="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-border" />
                            </div>

                            <Button type="submit">
                                <Search className="size-4" />
                                Filtrar
                            </Button>
                        </form>

                        {/* TABLA DE COMPROBANTES */}
                        <Table>
                            <TableHeader className="bg-primary [&_tr]:border-0">
                                <TableRow className="border-0 hover:bg-primary">
                                    <Th icon={FileText}>Tipo</Th>
                                    <Th icon={Hash}>Secuencial</Th>
                                    <Th icon={UserRound}>Cliente</Th>
                                    <Th icon={CalendarDays}>Fecha</Th>
                                    <Th icon={CircleDollarSign}>Total</Th>
                                    <Th icon={ShieldCheck}>Estado SRI</Th>
                                    <Th icon={AlertCircle}>Mensajes / Errores</Th>
                                    <Th icon={Wrench} center>Acciones</Th>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {comprobantes.data.length === 0 && (
                                    <TableRow className="hover:bg-transparent">
                                        <TableCell colSpan={8} className="py-14 text-center">
                                            <span className="mx-auto grid size-14 place-items-center rounded-2xl bg-secondary text-primary">
                                                <Inbox className="size-7" />
                                            </span>
                                            <p className="mt-4 font-semibold text-primary">No hay comprobantes</p>
                                            <p className="mt-1 text-sm text-primary/70">
                                                Prueba cambiando los filtros de búsqueda.
                                            </p>
                                        </TableCell>
                                    </TableRow>
                                )}

                                {comprobantes.data.map((c) => {
                                    const puedeReintentar = ['DEVUELTA', 'NO_AUTORIZADO', 'NO AUTORIZADO', 'ERROR', 'CREADO'].includes(c.estado_sri);
                                    const estaEncolando = loadingId === c.id;

                                    return (
                                        <TableRow key={c.id} className="border-secondary">
                                            <TableCell className="px-4 py-3">
                                                {getTipoBadge(c.tipo_comprobante)}
                                            </TableCell>
                                            <TableCell className="px-4 py-3 font-mono font-medium text-primary">
                                                {c.establecimiento}-{c.punto_emision}-{c.secuencial}
                                            </TableCell>
                                            <TableCell className="px-4 py-3 text-primary">
                                                {c.cliente?.razon_social || 'N/A'}
                                            </TableCell>
                                            <TableCell className="px-4 py-3 text-primary">
                                                <div className="font-medium">{c.fecha_emision}</div>
                                                {c.created_at && (
                                                    <span className="text-xs text-muted-foreground font-mono">
                                                        {obtenerHora(c.created_at)}
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="px-4 py-3 font-bold text-primary">
                                                ${c.importe_total}
                                            </TableCell>
                                            <TableCell className="px-4 py-3">
                                                {getEstadoBadge(c.estado_sri)}
                                            </TableCell>
                                            <TableCell
                                                className="max-w-xs truncate px-4 py-3 text-xs text-destructive"
                                                title={c.mensajes_sri ? obtenerMensajes(c.mensajes_sri).join(', ') : ''}
                                            >
                                                {c.mensajes_sri ? obtenerMensajes(c.mensajes_sri).join(', ') : '-'}
                                            </TableCell>
                                            <TableCell className="px-4 py-3 text-center">
                                                <div className="inline-flex items-center justify-center gap-1.5">
                                                    {/* Reintentar envío al SRI (01, 04, 05 fallidos) */}
                                                    {puedeReintentar && (
                                                        <ActionTooltip label={estaEncolando ? 'Encolando...' : 'Reintentar envío SRI'}>
                                                            <Button
                                                                type="button"
                                                                size="icon"
                                                                variant="outline"
                                                                aria-label="Reintentar envío SRI"
                                                                onClick={() => handleReintentarSri(c.id)}
                                                                disabled={estaEncolando}
                                                                className="size-8 border-amber-500/40 bg-amber-50/60 text-amber-700 hover:bg-amber-100 hover:text-amber-800"
                                                            >
                                                                {estaEncolando ? (
                                                                    <Loader2 className="size-4 animate-spin" />
                                                                ) : (
                                                                    <RotateCcw className="size-4" />
                                                                )}
                                                            </Button>
                                                        </ActionTooltip>
                                                    )}

                                                    {/* Acciones derivadas para Facturas (01) */}
                                                    {c.tipo_comprobante === '01' && (
                                                        <>
                                                            <ActionTooltip label="Emitir Nota de Crédito">
                                                                <Button
                                                                    asChild
                                                                    size="icon"
                                                                    variant="outline"
                                                                    className="size-8 border-border/80 bg-white text-primary hover:border-purple-300 hover:bg-purple-50 hover:text-purple-700"
                                                                >
                                                                    <Link
                                                                        href={route('notas-credito.create', { factura: c.id })}
                                                                        aria-label="Emitir Nota de Crédito"
                                                                    >
                                                                        <FileMinus className="size-4" />
                                                                    </Link>
                                                                </Button>
                                                            </ActionTooltip>

                                                            <ActionTooltip label="Emitir Nota de Débito">
                                                                <Button
                                                                    asChild
                                                                    size="icon"
                                                                    variant="outline"
                                                                    className="size-8 border-border/80 bg-white text-primary hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700"
                                                                >
                                                                    <Link
                                                                        href={route('notas-debito.create', { factura: c.id })}
                                                                        aria-label="Emitir Nota de Débito"
                                                                    >
                                                                        <FilePlus className="size-4" />
                                                                    </Link>
                                                                </Button>
                                                            </ActionTooltip>

                                                            <ActionTooltip label="Emitir Guía de Remisión">
                                                                <Button
                                                                    asChild
                                                                    size="icon"
                                                                    variant="outline"
                                                                    className="size-8 border-border/80 bg-white text-primary hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700"
                                                                >
                                                                    <Link
                                                                        href={route('guias.create', { factura: c.id })}
                                                                        aria-label="Emitir Guía de Remisión"
                                                                    >
                                                                        <Truck className="size-4" />
                                                                    </Link>
                                                                </Button>
                                                            </ActionTooltip>
                                                        </>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    );
                                })}
                            </TableBody>
                        </Table>

                        {/* PAGINACIÓN */}
                        {comprobantes.links && comprobantes.links.length > 3 && (
                            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border/40 p-4 bg-secondary/10">
                                <span className="text-sm text-primary/70">
                                    Mostrando {comprobantes.from || 0} a {comprobantes.to || 0} de {comprobantes.total || 0} resultados
                                </span>
                                <div className="flex flex-wrap gap-1">
                                    {comprobantes.links.map((link, key) => (
                                        link.url ? (
                                            <Link
                                                key={key}
                                                href={link.url}
                                                preserveState
                                                className={`px-3 py-1.5 text-xs rounded-md border transition-colors ${link.active
                                                    ? 'bg-primary text-primary-foreground border-primary font-bold'
                                                    : 'bg-white text-primary border-input hover:bg-secondary'
                                                }`}
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        ) : (
                                            <span
                                                key={key}
                                                className="px-3 py-1.5 text-xs rounded-md border border-input/40 bg-secondary/30 text-primary/40 cursor-not-allowed"
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        )
                                    ))}
                                </div>
                            </div>
                        )}

                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
