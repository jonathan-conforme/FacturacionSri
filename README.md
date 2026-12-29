<!-- ══════════════════ CABECERA ══════════════════ -->
<p align="center">
  <img src="https://capsule-render.vercel.app/api?type=waving&color=0:064e3b,50:10b981,100:facc15&height=190&section=header&text=Facturaci%C3%B3n%20SRI&fontColor=ffffff&fontSize=46&fontAlignY=36&desc=Facturaci%C3%B3n%20electr%C3%B3nica%20para%20Ecuador%20%C2%B7%20Laravel%20%2B%20React%20%2B%20XAdES-BES&descSize=17&descAlignY=58&animation=fadeIn" alt="Facturación SRI — facturación electrónica para Ecuador" />
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white&labelColor=0F172A" alt="Laravel 12" />
  <img src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white&labelColor=0F172A" alt="PHP 8.2+" />
  <img src="https://img.shields.io/badge/React-Inertia%202-61DAFB?style=for-the-badge&logo=react&logoColor=0F172A&labelColor=0F172A" alt="React + Inertia" />
  <img src="https://img.shields.io/badge/Tailwind-CSS-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white&labelColor=0F172A" alt="Tailwind CSS" />
  <img src="https://img.shields.io/badge/Java-firma%20XAdES--BES-ED8B00?style=for-the-badge&logo=openjdk&logoColor=white&labelColor=0F172A" alt="Java" />
  <img src="https://img.shields.io/badge/SRI-Ecuador-FACC15?style=for-the-badge&logoColor=0F172A&labelColor=0F172A" alt="SRI Ecuador" />
</p>

<p align="center">
  <a href="#-instalación"><img src="https://img.shields.io/badge/%F0%9F%9A%80%20Instalar-10B981?style=for-the-badge&labelColor=0F172A" alt="Instalar" /></a>
  <a href="#-cómo-funciona-una-factura"><img src="https://img.shields.io/badge/%F0%9F%A7%BE%20C%C3%B3mo%20funciona-FACC15?style=for-the-badge&labelColor=0F172A" alt="Cómo funciona" /></a>
  <a href="#-estado-del-proyecto"><img src="https://img.shields.io/badge/%F0%9F%97%BA%20Estado-064E3B?style=for-the-badge&labelColor=0F172A" alt="Estado" /></a>
  <a href="https://github.com/jonathan-conforme/FacturacionSri/issues"><img src="https://img.shields.io/badge/%F0%9F%97%82%20Issues-0F766E?style=for-the-badge&logo=github&logoColor=white&labelColor=0F172A" alt="Issues" /></a>
</p>

---

<!-- ══════════════════ INTRO ══════════════════ -->
<h3 align="center">Emite facturas y notas de crédito electrónicas, fírmalas con tu certificado<br />y envíalas al SRI sin salir del panel.</h3>

<p align="center">
  Genera la clave de acceso, construye el XML, lo firma en <b>XAdES-BES</b>,<br />
  lo manda a <i>Recepción</i> y consulta la <i>Autorización</i> del SRI.
</p>

<p align="center">
  <sub>Facturas · Notas de crédito · Clientes · Emisor · Ambiente de pruebas y producción</sub>
</p>

<br />

<!-- ══════════════════ TRES CAMINOS ══════════════════ -->
<table align="center">
  <tr>
    <td align="center" width="33%">
      <img src="https://img.shields.io/badge/-Configurar-10B981?style=for-the-badge&logo=laravel&logoColor=white" alt="" /><br /><br />
      <b>Datos del emisor</b><br />
      RUC · establecimiento · punto de emisión<br /><br />
      <sub>Sube tu <code>.p12</code>; la contraseña<br />se guarda cifrada</sub>
    </td>
    <td align="center" width="33%">
      <img src="https://img.shields.io/badge/-Emitir-FACC15?style=for-the-badge&logo=readthedocs&logoColor=0F172A" alt="" /><br /><br />
      <b>Factura o nota de crédito</b><br />
      Totales e IVA calculados solos<br /><br />
      <sub>Firma y envío al SRI<br />en un solo paso</sub>
    </td>
    <td align="center" width="33%">
      <img src="https://img.shields.io/badge/-Seguir-064E3B?style=for-the-badge&logo=checkmarx&logoColor=white" alt="" /><br /><br />
      <b>Estado de cada comprobante</b><br />
      Buscar y filtrar por estado<br /><br />
      <sub>Mensajes del SRI guardados<br />junto a cada documento</sub>
    </td>
  </tr>
</table>

<br />

---

<!-- ══════════════════ 01 CARACTERÍSTICAS ══════════════════ -->

## <img src="https://img.shields.io/badge/-01-10B981?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Qué incluye

| | Función | Detalle |
| :-: | --- | --- |
| 🏢 | **Emisor** | RUC, razón social, direcciones, establecimiento, punto de emisión, contribuyente especial y obligado a llevar contabilidad. |
| 🔐 | **Certificado digital** | Carga de `.p12` / `.pfx` con validación de formato y contraseña; la contraseña se guarda cifrada. |
| 🧪 | **Ambientes** | Pruebas (`celcer.sri.gob.ec`) y producción (`cel.sri.gob.ec`), seleccionables por emisor. |
| 👥 | **Clientes** | Alta y listado con tipo de identificación (RUC, cédula, pasaporte, consumidor final, exterior). |
| 🧾 | **Facturas (01)** | Varios ítems, descuento por línea, IVA por tarifa, propina, clave de acceso de 49 dígitos con módulo 11. |
| ↩️ | **Notas de crédito (04)** | Sobre una factura existente; no permite acreditar más que el total; en producción exige factura autorizada. |
| ✍️ | **Firma XAdES-BES** | El XML se firma con un firmador Java usando tu certificado. |
| 📡 | **SRI** | Envío a *Recepción* y consulta a *Autorización* por SOAP. |
| 🔎 | **Listado** | Búsqueda por clave, secuencial, cliente o identificación; filtro por estado. |
| 📚 | **Catálogos SRI** | Tipos de comprobante, tarifas de IVA y tipos de identificación cargados por seeder. |

<br />

---

<!-- ══════════════════ 02 CÓMO FUNCIONA ══════════════════ -->

## <img src="https://img.shields.io/badge/-02-FACC15?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Cómo funciona una factura

```mermaid
flowchart LR
    A([Formulario de factura]) --> B[Calcular totales e IVA]
    B --> C[Generar clave de acceso<br/>49 dígitos · módulo 11]
    C --> D[Construir XML 1.1.0]
    D --> E[Firmar XAdES-BES<br/>firmador Java]
    E --> F{Recepción SRI}
    F -- RECIBIDA --> G{Autorización SRI}
    F -- DEVUELTA --> H([Guardar mensajes de error])
    G -- AUTORIZADO --> I([Comprobante autorizado])
    G -- otro estado --> H
```

Cada comprobante queda guardado con su estado (`CREADO`, `DEVUELTA`, `AUTORIZADO`, `NO AUTORIZADO`…), los mensajes del SRI y las rutas de su XML generado y firmado.

<br />

---

<!-- ══════════════════ 03 STACK ══════════════════ -->

## <img src="https://img.shields.io/badge/-03-064E3B?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Stack tecnológico

<table>
  <tr>
    <td width="33%" valign="top">
      <h4>Backend</h4>
      <p>PHP 8.2+ · Laravel 12<br />Sanctum · Breeze<br />Extensión <code>soap</code> para el SRI</p>
    </td>
    <td width="33%" valign="top">
      <h4>Frontend</h4>
      <p>React · Inertia.js 2<br />Vite · Tailwind CSS<br />Componentes estilo shadcn/ui · Ziggy</p>
    </td>
    <td width="33%" valign="top">
      <h4>Firma y datos</h4>
      <p>Java (firmador XAdES-BES)<br />OpenSSL · xmlseclibs<br />SQLite por defecto</p>
    </td>
  </tr>
</table>

<br />

---

<!-- ══════════════════ 04 INSTALACIÓN ══════════════════ -->

## <img src="https://img.shields.io/badge/-04-10B981?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Instalación

**Requisitos:** PHP 8.2+ con `soap`, `openssl`, `mbstring`, `dom`, `libxml` y el driver de tu base de datos · Composer 2 · Node.js 18+ · **Java (JRE 8 o superior)** · un certificado de firma electrónica `.p12` vigente emitido por una entidad autorizada.

```bash
git clone https://github.com/jonathan-conforme/FacturacionSri.git
cd FacturacionSri

composer run setup          # dependencias, .env, clave, migraciones y build
php artisan db:seed --class=SriCatalogosSeeder
```

<details>
<summary><b>Prefiero hacerlo paso a paso</b></summary>

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # si usas SQLite
php artisan migrate
php artisan db:seed --class=SriCatalogosSeeder
npm install
npm run build
```

</details>

### Firmador Java

La firma XAdES-BES se hace con un programa Java que el sistema ejecuta desde `storage/app/binaries/`:

```
storage/app/binaries/
├── FirmadorSri.java        # programa de firma
└── libs/                   # librerías .jar que usa el firmador
```

> [!IMPORTANT]
> Esta carpeta **no está incluida en el repositorio**. Debes colocar ahí el firmador y sus librerías antes de poder firmar. Hoy la ejecución usa el separador de classpath de Windows (`.;`); en Linux o macOS hay que cambiarlo a `:`.

### Desarrollo

```bash
composer run dev
```

Levanta servidor, cola, logs y Vite. La app queda en **http://localhost:8000**.

<br />

---

<!-- ══════════════════ 05 USO ══════════════════ -->

## <img src="https://img.shields.io/badge/-05-FACC15?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Primeros pasos

1. Crea una cuenta e inicia sesión.
2. En **Emisor**, completa los datos de tu empresa, elige el ambiente (empieza en **Pruebas**) y sube tu `.p12` con su contraseña.
3. En **Clientes**, registra a quién le vas a facturar.
4. En **Facturas → Nueva**, agrega los ítems y emite. El sistema firma y envía al SRI.
5. Revisa el estado en el listado. Si fue devuelta, verás los mensajes del SRI.
6. Para anular el efecto de una factura, emite una **Nota de crédito** desde **Notas de crédito**.
7. Cuando todo funcione en pruebas, cambia el ambiente a **Producción**.

> [!TIP]
> Antes de pasar a producción, emite varios comprobantes en pruebas y verifica que lleguen como `AUTORIZADO`.

<br />

---

<!-- ══════════════════ 06 ESTRUCTURA ══════════════════ -->

## <img src="https://img.shields.io/badge/-06-064E3B?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Cómo está organizado

```
app/
  Http/
    Controllers/                 Factura · NotaCredito · Cliente · Emisor
    Requests/Factura/            validación de formularios
  Models/                        Emisor · Cliente · Comprobante · DetalleComprobante · catálogos
  Rules/ValidP12Certificate.php  valida el .p12 y su contraseña
  Services/
    FacturaService.php           orquesta la emisión de facturas
    NotaCreditoService.php       orquesta la emisión de notas de crédito
    Sri/
      SriService.php             clave de acceso y SOAP (Recepción / Autorización)
      SignatureService.php       invoca el firmador Java
    Xml/
      XmlFacturaBuilder.php      XML de factura
      XmlNotaCreditoBuilder.php  XML de nota de crédito
database/
  migrations/                    emisors · clientes · comprobantes · detalle_comprobantes · catálogos
  seeders/SriCatalogosSeeder.php catálogos del SRI
resources/js/Pages/              Facturas · NotasCredito · Clientes · Emisor · Dashboard
validar_xml.php                  utilidad para validar un XML contra un XSD
```

<br />

---

<!-- ══════════════════ 07 ESTADO ══════════════════ -->

## <img src="https://img.shields.io/badge/-07-10B981?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Estado del proyecto

| Estado | Funcionalidad |
| :-: | --- |
| ✅ | Emisor con certificado `.p12` cifrado |
| ✅ | Clientes |
| ✅ | Factura (01) con firma y envío al SRI |
| ✅ | Nota de crédito (04) con validaciones y reintentos de autorización |
| ✅ | Catálogos del SRI |
| 🟡 | Varias empresas / usuarios aislados (hoy hay un único emisor para todo el sistema) |
| ⬜ | RIDE en PDF y envío del comprobante al cliente por correo |
| ⬜ | Guardar número de autorización y XML autorizado |
| ⬜ | Reintentos automáticos de comprobantes pendientes |
| ⬜ | Retención (07), guía de remisión (06), nota de débito (05), liquidación de compra (03) |
| ⬜ | Reportes y anexos (ATS) |
| ⬜ | Pruebas automatizadas del flujo de facturación |

<br />

---

<!-- ══════════════════ SEGURIDAD ══════════════════ -->

## <img src="https://img.shields.io/badge/-08-FACC15?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Seguridad

<table>
  <tr>
    <td width="50%" valign="top">
      <h4>🔒 Antes de producción</h4>
      <ul>
        <li><code>APP_DEBUG=false</code> y <b>HTTPS</b> siempre.</li>
        <li>La contraseña del <code>.p12</code> se cifra con <code>APP_KEY</code>: <b>respáldala</b>; si la pierdes, no podrás descifrarla.</li>
        <li>Protege <code>storage/app/private/</code> y haz copias cifradas.</li>
        <li>Usa un certificado vigente y renuévalo antes de que venza.</li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <h4>🚫 Nunca subas al repositorio</h4>
      <ul>
        <li><code>.env</code></li>
        <li>Archivos <code>.p12</code> / <code>.pfx</code></li>
        <li>Contraseñas del certificado</li>
        <li>XML de clientes reales</li>
      </ul>
    </td>
  </tr>
</table>

<br />

---

## <img src="https://img.shields.io/badge/-09-064E3B?style=flat-square&labelColor=0F172A" alt="" />&nbsp; Pruebas y licencia

```bash
composer test
```

**Licencia:** por definir. Agrega un archivo `LICENSE` antes de distribuir o comercializar el software.

> La validez de cada comprobante la determina la **autorización del SRI**, que exige una firma con certificado emitido por una entidad autorizada y el cumplimiento de la ficha técnica vigente. Revísala y consulta con un contador o abogado tributario antes de usar el sistema en producción.

<br />

<p align="center">
  <sub>Construido sobre <a href="https://laravel.com">Laravel</a> (licencia MIT)</sub>
</p>

<p align="center">
  <img src="https://capsule-render.vercel.app/api?type=waving&color=0:064e3b,50:10b981,100:facc15&height=90&section=footer" alt="" />
</p>
