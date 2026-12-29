<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRetencionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('docs_sustento') && is_array($this->docs_sustento)) {
            $docs = collect($this->docs_sustento)->map(function ($doc) {
                $numLimpio = preg_replace('/\D/', '', (string) ($doc['num_doc_sustento'] ?? ''));
                $autLimpia = preg_replace('/\D/', '', (string) ($doc['num_aut_doc_sustento'] ?? ''));

                return array_merge($doc, [
                    'num_doc_sustento_xml' => $numLimpio,
                    'num_aut_doc_sustento' => $autLimpia,
                ]);
            })->all();

            $this->merge(['docs_sustento' => $docs]);
        }
    }

    public function rules(): array
    {
        return [
            'version_xml' => ['nullable', 'string', 'in:1.0.0,2.0.0'],
            'es_autorretencion' => ['boolean'],
            'emisor_id' => ['required', 'exists:emisors,id'],
            'cliente_id' => [
                Rule::requiredIf(! $this->boolean('es_autorretencion')),
                'nullable',
                'exists:clientes,id',
            ],
            'parte_rel' => ['required', 'string', 'in:SI,NO'],
            'tipo_sujeto_retenido' => ['required', 'string', 'in:01,02'],
            'fecha_emision' => ['required', 'date'],
            'periodo_fiscal' => ['required', 'string', 'regex:~^(0[1-9]|1[0-2])/[0-9]{4}$~'],
            'establecimiento' => ['nullable', 'string', 'size:3'],
            'punto_emision' => ['nullable', 'string', 'size:3'],

            'docs_sustento' => ['required', 'array', 'min:1'],
            'docs_sustento.*.cod_sustento' => ['required', 'string', 'size:2'],
            'docs_sustento.*.cod_doc_sustento' => ['required', 'string', 'size:2'],
            'docs_sustento.*.num_doc_sustento' => ['required', 'string', 'max:17'],
            'docs_sustento.*.num_doc_sustento_xml' => ['required', 'string', 'digits:15'],
            'docs_sustento.*.fecha_emision_doc_sustento' => ['required', 'date'],
            'docs_sustento.*.fecha_registro_contable' => ['nullable', 'date'],
            'docs_sustento.*.num_aut_doc_sustento' => ['required', 'string', 'regex:/^(\d{10}|\d{37}|\d{49})$/'],
            'docs_sustento.*.pago_loc_ext' => ['required', 'string', 'in:01,02'],
            'docs_sustento.*.tipo_regi' => ['required_if:docs_sustento.*.pago_loc_ext,02', 'nullable', 'string', 'in:01,02,03'],
            'docs_sustento.*.pais_efec_pago' => ['required_if:docs_sustento.*.pago_loc_ext,02', 'nullable', 'string', 'size:3'],
            'docs_sustento.*.aplic_conv_dob_trib' => ['required_if:docs_sustento.*.pago_loc_ext,02', 'nullable', 'string', 'in:SI,NO'],
            'docs_sustento.*.pag_ext_suj_ret_nor_leg' => ['required_if:docs_sustento.*.pago_loc_ext,02', 'nullable', 'string', 'in:SI,NO'],

            'docs_sustento.*.total_sin_impuestos' => ['required', 'numeric', 'gt:0'],
            'docs_sustento.*.codigo_porcentaje_iva' => ['required', 'string', 'in:0,2,3,4,5,6,7,8,10'],
            'docs_sustento.*.tarifa_iva' => ['required', 'numeric', 'gte:0'],
            'docs_sustento.*.valor_iva_sustento' => ['required', 'numeric', 'gte:0'],
            'docs_sustento.*.importe_total' => ['required', 'numeric', 'gt:0'],
            'docs_sustento.*.forma_pago' => ['required', 'string', 'size:2'],

            'docs_sustento.*.retenciones' => ['required', 'array', 'min:1'],
            'docs_sustento.*.retenciones.*.codigo_impuesto' => ['required', 'string', 'in:1,2,6'],
            'docs_sustento.*.retenciones.*.codigo_retencion' => ['required', 'string', 'max:5'],
            'docs_sustento.*.retenciones.*.base_imponible' => ['required', 'numeric', 'gt:0'],
            'docs_sustento.*.retenciones.*.porcentaje_retener' => ['required', 'numeric', 'gte:0', 'lte:100'],
            'docs_sustento.*.retenciones.*.valor_retenido' => ['nullable', 'numeric', 'gte:0'],

            'info_adicional' => ['nullable', 'array'],
            'info_adicional.*.nombre' => ['required_with:info_adicional', 'string', 'max:300'],
            'info_adicional.*.valor' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return [
            'emisor_id.required' => 'Debe seleccionar un Agente de Retención (Emisor).',
            'cliente_id.required' => 'Debe seleccionar un Sujeto Retenido / Proveedor.',
            'fecha_emision.required' => 'La fecha de emisión es obligatoria.',
            'periodo_fiscal.required' => 'El período fiscal es obligatorio.',
            'periodo_fiscal.regex' => 'El período fiscal debe tener formato MM/YYYY (ej. 12/2026).',
            'docs_sustento.required' => 'Debe agregar al menos un documento sustento.',
            'docs_sustento.*.num_doc_sustento.required' => 'El número de documento sustento es obligatorio.',
            'docs_sustento.*.num_doc_sustento_xml.digits' => 'El número de comprobante sustento debe tener 15 dígitos (ej. 001-001-000000123).',
            'docs_sustento.*.fecha_emision_doc_sustento.required' => 'La fecha de emisión del documento sustento es obligatoria.',
            'docs_sustento.*.num_aut_doc_sustento.required' => 'El número de autorización del documento sustento es obligatorio.',
            'docs_sustento.*.num_aut_doc_sustento.regex' => 'El número de autorización debe tener exactamente 10, 37 o 49 dígitos.',
            'docs_sustento.*.total_sin_impuestos.required' => 'El subtotal de la factura es obligatorio.',
            'docs_sustento.*.total_sin_impuestos.gt' => 'El subtotal de la factura debe ser mayor a $0.00.',
            'docs_sustento.*.importe_total.gt' => 'El total de la factura sustento debe ser mayor a $0.00.',
            'docs_sustento.*.retenciones.required' => 'Debe registrar al menos una retención en el documento.',
            'docs_sustento.*.retenciones.*.codigo_retencion.required' => 'El código de retención SRI es obligatorio.',
            'docs_sustento.*.retenciones.*.base_imponible.required' => 'La base imponible es obligatoria.',
            'docs_sustento.*.retenciones.*.base_imponible.gt' => 'La base imponible debe ser mayor a $0.00.',
            'docs_sustento.*.retenciones.*.porcentaje_retener.required' => 'El porcentaje de retención es obligatorio.',
        ];
    }
}
