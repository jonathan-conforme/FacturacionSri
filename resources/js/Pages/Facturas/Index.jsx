import React, { useEffect, useRef, useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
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
    ChevronDown,
    FileCode2,
    FileMinus,
    FilePlus,
    FileText,
    Filter,
    Inbox,
    Loader2,
    MoreHorizontal,
    RefreshCw,
    RotateCcw,
    Search,
    Truck,
} from 'lucide-react';

function RowActionMenu({ c, open, onToggle, onClose, onReintentar, estaEncolando, puedeReintentar }) {
    const menuRef = useRef(null);
    const [posicion, setPosicion] = useState({});

    // Posición fija para que el menú no lo recorte el scroll de la tabla
    const alternar = (e) => {
        const r = e.currentTarget.getBoundingClientRect();
        const arriba = window.innerHeight - r.bottom < 200;
        setPosicion({
            right: document.documentElement.clientWidth - r.right,
            ...(arriba ? { bottom: window.innerHeight - r.top + 6 } : { top: r.bottom + 6 }),
        });
        onToggle();
    };

    useEffect(() => {
        if (!open) return;
        const onDocClick = (e) => {
            if (menuRef.current && !menuRef.current.contains(e.target)) onClose();
        };
        const onKeyDown = (e) => {
            if (e.key === 'Escape') onClose();
        };
        document.addEventListener('mousedown', onDocClick);
        document.addEventListener('keydown', onKeyDown);
        window.addEventListener('scroll', onClose, true);
        window.addEventListener('resize', onClose);
        return () => {
            document.removeEventListener('mousedown', onDocClick);
            document.removeEventListener('keydown', onKeyDown);
            window.removeEventListener('scroll', onClose, true);
            window.removeEventListener('resize', onClose);
        };
    }, [open, onClose]);

    const tieneXml = Boolean(c.xml_autorizado_path || c.xml_firmado_path || c.xml_generado_path);

    return (
        <div ref={menuRef} className="relative inline-flex items-center justify-end gap-1">
            {c.estado_sri === 'AUTORIZADO' && (
                <a
                    href={route('comprobantes.ride', c.id)}
                    target="_blank"
                    rel="noreferrer"
                    title="Ver RIDE PDF"
                    className="inline-flex size-7 items-center justify-center rounded-md border border-border/80 bg-white text-primary hover:bg-secondary"
                >
                    <FileText className="size-3.5" />
                </a>
            )}

            {puedeReintentar && (
                <Button
                    type="button"
                    size="icon"
                    variant="outline"
                    disabled={estaEncolando}
                    onClick={() => onReintentar(c.id)}
                    title="Reintentar SRI"
                    className="size-7 border-amber-500/40 bg-amber-50/70 text-amber-700 hover:bg-amber-100"
                >
                    {estaEncolando ? <Loader2 className="size-3.5 animate-spin" /> : <RotateCcw className="size-3.5" />}
                </Button>
            )}

            <Button
                type="button"
                size="icon"
                variant="outline"
                onClick={alternar}
                aria-expanded={open}
                aria-label="Más acciones"
                className="size-7 border-border/80 bg-white text-primary hover:bg-secondary"
            >
                <MoreHorizontal className="size-3.5" />
            </Button>

            {open && (
                <div
                    role="menu"
                    style={posicion}
                    className="fixed z-50 w-44 rounded-lg border border-border bg-white p-1 text-left shadow-lg"
                >
                    {tieneXml && (
                        <a
                            href={route('comprobantes.xml', c.id)}
                            onClick={onClose}
                            className="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs text-primary hover:bg-secondary"
                        >
                            <FileCode2 className="size-3.5" />
                            Descargar XML
                        </a>
                    )}
                    {c.tipo_comprobante === '01' && (
                        <>
                            <Link
                                href={route('notas-credito.create', { factura: c.id })}
                                onClick={onClose}
                                className="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs text-primary hover:bg-purple-50 hover:text-purple-700"
                            >
                                <FileMinus className="size-3.5" />
                                Nota de Crédito
                            </Link>
                            <Link
                                href={route('notas-debito.create', { factura: c.id })}
                                onClick={onClose}
                                className="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs text-primary hover:bg-amber-50 hover:text-amber-700"
                            >
                                <FilePlus className="size-3.5" />
                                Nota de Débito
                            </Link>
                            <Link
                                href={route('guias.create', { factura: c.id })}
                                onClick={onClose}
                                className="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs text-primary hover:bg-emerald-50 hover:text-emerald-700"
                            >
                                <Truck className="size-3.5" />
                                Guía de Remisión
                            </Link>
                        </>
                    )}
                </div>
            )}
        </div>
    );
}

export default function Index({ comprobantes, filters }) {
    const [loadingId, setLoadingId] = useState(null);
    const [openMenuId, setOpenMenuId] = useState(null);
    const [intentosPolling, setIntentosPolling] = useState(0);
    const [search, setSearch] = useState(filters.search || '');
    const [estado, setEstado] = useState(filters.estado || '');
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
        setOpenMenuId(null);
        setIntentosPolling(0);
        router.post(
            route('comprobantes.reintentarSri', id),
            {},
            { onFinish: () => setLoadingId(null) }
        );
    };

    const obtenerHora = (createdAt) => {
        if (!createdAt) return '';
        return new Date(createdAt).toLocaleTimeString('es-EC', {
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
            <Badge
                variant="outline"
                className={`inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-semibold ${styles[estadoSri] || styles.CREADO}`}
            >
                {enProceso && <Loader2 className="size-3 animate-spin" />}
                {estadoSri || 'PENDIENTE'}
            </Badge>
        );
    };

    const getTipoBadge = (tipo) => {
        const tipos = {
            '01': { label: 'Factura', style: 'border-blue-500/30 bg-blue-500/10 text-blue-700' },
            '04': { label: 'N. Crédito', style: 'border-purple-500/30 bg-purple-500/10 text-purple-700' },
            '05': { label: 'N. Débito', style: 'border-amber-500/30 bg-amber-500/10 text-amber-700' },
            '07': { label: 'Retención', style: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700' },
        };
        const cfg = tipos[tipo] || { label: `Cod. ${tipo}`, style: 'border-border bg-secondary text-primary' };

        return (
            <Badge variant="outline" className={`whitespace-nowrap rounded-md px-2 py-0.5 text-[11px] font-semibold ${cfg.style}`}>
                {cfg.label}
            </Badge>
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between gap-4">
                    <div className="flex items-center gap-2.5">
                        <span className="grid size-9 place-items-center rounded-lg bg-secondary text-primary">
                            <FileText className="size-4" />
                        </span>
                        <h2 className="text-lg font-semibold text-primary">Comprobantes Electrónicos</h2>
                    </div>

                    {hayPendientes && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => {
                                setIntentosPolling(0);
                                router.reload({ only: ['comprobantes'], preserveState: true, preserveScroll: true });
                            }}
                            className="gap-1.5 text-primary"
                        >
                            <RefreshCw className={`size-3.5 ${intentosPolling < MAX_INTENTOS ? 'animate-spin' : ''}`} />
                            {intentosPolling >= MAX_INTENTOS ? 'Consultar estado' : 'Sincronizando...'}
                        </Button>
                    )}
                </div>
            }
        >
            <Head title="Comprobantes" />

            <div className="min-h-screen bg-secondary/40 py-6">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <Card className="gap-0 border-border/60 py-0 shadow-sm">
                        <form onSubmit={handleFilter} className="flex flex-wrap items-center gap-2.5 border-b border-border/40 px-4 py-3">
                            <div className="relative w-full sm:w-72">
                                <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    type="text"
                                    placeholder="Buscar cliente, RUC o clave..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    className="h-9 bg-secondary/40 pl-9 text-sm text-primary"
                                />
                            </div>

                            <div className="relative">
                                <Filter className="pointer-events-none absolute left-3 top-1/2 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                <select
                                    value={estado}
                                    onChange={(e) => setEstado(e.target.value)}
                                    className="h-9 appearance-none rounded-md border border-input bg-secondary/40 pl-8 pr-8 text-sm text-primary outline-none focus-visible:border-ring"
                                >
                                    <option value="">Todos los estados</option>
                                    <option value="EN_COLA">EN COLA</option>
                                    <option value="AUTORIZADO">AUTORIZADO</option>
                                    <option value="DEVUELTA">DEVUELTA</option>
                                    <option value="NO AUTORIZADO">NO AUTORIZADO</option>
                                    <option value="ERROR">ERROR</option>
                                </select>
                                <ChevronDown className="pointer-events-none absolute right-2.5 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                            </div>

                            <Button type="submit" size="sm" className="h-9">
                                Filtrar
                            </Button>
                        </form>

                        <div className="overflow-x-auto overflow-y-visible">
                            <Table className="min-w-[920px] text-sm">
                                <TableHeader className="bg-primary [&_tr]:border-0">
                                    <TableRow className="border-0 hover:bg-primary">
                                        <TableHead className="h-10 px-3 text-[11px] font-semibold uppercase tracking-wider text-primary-foreground">Tipo</TableHead>
                                        <TableHead className="h-10 px-3 text-[11px] font-semibold uppercase tracking-wider text-primary-foreground">Número</TableHead>
                                        <TableHead className="h-10 px-3 text-[11px] font-semibold uppercase tracking-wider text-primary-foreground">Cliente</TableHead>
                                        <TableHead className="h-10 px-3 text-[11px] font-semibold uppercase tracking-wider text-primary-foreground">Fecha</TableHead>
                                        <TableHead className="h-10 px-3 text-right text-[11px] font-semibold uppercase tracking-wider text-primary-foreground">Total</TableHead>
                                        <TableHead className="h-10 px-3 text-[11px] font-semibold uppercase tracking-wider text-primary-foreground">Estado</TableHead>
                                        <TableHead className="h-10 px-3 text-[11px] font-semibold uppercase tracking-wider text-primary-foreground">Mensaje SRI</TableHead>
                                        <TableHead className="h-10 w-[108px] px-3 text-right text-[11px] font-semibold uppercase tracking-wider text-primary-foreground">Acciones</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {comprobantes.data.length === 0 && (
                                        <TableRow className="hover:bg-transparent">
                                            <TableCell colSpan={8} className="py-12 text-center">
                                                <span className="mx-auto grid size-12 place-items-center rounded-xl bg-secondary text-primary">
                                                    <Inbox className="size-6" />
                                                </span>
                                                <p className="mt-3 font-semibold text-primary">No hay comprobantes</p>
                                                <p className="mt-1 text-xs text-muted-foreground">
                                                    Prueba cambiando los filtros de búsqueda.
                                                </p>
                                            </TableCell>
                                        </TableRow>
                                    )}

                                    {comprobantes.data.map((c) => {
                                        const puedeReintentar = ['DEVUELTA', 'NO_AUTORIZADO', 'NO AUTORIZADO', 'ERROR', 'CREADO'].includes(c.estado_sri);
                                        const estaEncolando = loadingId === c.id;
                                        const mensajes = c.mensajes_sri ? obtenerMensajes(c.mensajes_sri).join(' · ') : '';

                                        return (
                                            <TableRow key={c.id} className="border-secondary/80 hover:bg-secondary/30">
                                                <TableCell className="whitespace-nowrap px-3 py-2.5">
                                                    {getTipoBadge(c.tipo_comprobante)}
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap px-3 py-2.5 font-mono text-xs font-medium text-primary">
                                                    {c.establecimiento}-{c.punto_emision}-{c.secuencial}
                                                </TableCell>
                                                <TableCell className="max-w-[180px] truncate px-3 py-2.5 text-primary" title={c.cliente?.razon_social || 'N/A'}>
                                                    {c.cliente?.razon_social || 'N/A'}
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap px-3 py-2.5 text-xs tabular-nums text-primary">
                                                    <div>{c.fecha_emision}</div>
                                                    {c.created_at && (
                                                        <div className="font-mono text-[11px] text-muted-foreground">
                                                            {obtenerHora(c.created_at)}
                                                        </div>
                                                    )}
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap px-3 py-2.5 text-right font-mono text-xs font-semibold tabular-nums text-primary">
                                                    ${c.importe_total}
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap px-3 py-2.5">
                                                    {getEstadoBadge(c.estado_sri)}
                                                </TableCell>
                                                <TableCell className="max-w-[190px] truncate px-3 py-2.5 text-xs text-destructive" title={mensajes}>
                                                    {mensajes || <span className="text-muted-foreground">—</span>}
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap px-3 py-2.5 text-right">
                                                    <RowActionMenu
                                                        c={c}
                                                        open={openMenuId === c.id}
                                                        onToggle={() => setOpenMenuId((prev) => (prev === c.id ? null : c.id))}
                                                        onClose={() => setOpenMenuId(null)}
                                                        onReintentar={handleReintentarSri}
                                                        estaEncolando={estaEncolando}
                                                        puedeReintentar={puedeReintentar}
                                                    />
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        </div>

                        {comprobantes.links && comprobantes.links.length > 3 && (
                            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border/40 bg-secondary/10 px-4 py-3">
                                <span className="text-xs text-primary/70">
                                    Mostrando {comprobantes.from || 0}–{comprobantes.to || 0} de {comprobantes.total || 0}
                                </span>
                                <div className="flex flex-wrap gap-1">
                                    {comprobantes.links.map((link, key) =>
                                        link.url ? (
                                            <Link
                                                key={key}
                                                href={link.url}
                                                preserveState
                                                className={`rounded-md border px-2.5 py-1 text-xs transition-colors ${
                                                    link.active
                                                        ? 'border-primary bg-primary font-semibold text-primary-foreground'
                                                        : 'border-input bg-white text-primary hover:bg-secondary'
                                                }`}
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        ) : (
                                            <span
                                                key={key}
                                                className="cursor-not-allowed rounded-md border border-input/40 bg-secondary/30 px-2.5 py-1 text-xs text-primary/40"
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        )
                                    )}
                                </div>
                            </div>
                        )}
                    </Card>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}