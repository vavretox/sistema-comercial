@extends('layouts.app')

@section('content')
@php
    $signatures = $settings['signatures'] ?? [];
    $yearChange = $settings['year_change'] ?? [];
@endphp
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Configuracion del Sistema</h1>
            <div class="page-subtitle">Impresion, formato documental, identidad visual y parametros de cambio de gestion.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('configuracion.update') }}" enctype="multipart/form-data" class="stack-14">
        @csrf
        @method('PUT')

        <div class="config-section">
            <div>
                <h3>Empresa e identidad</h3>
                <div class="help">Datos generales que alimentan encabezados, logo y pie documental.</div>
            </div>
            <div class="grid grid-3">
                <label class="field">
                    <span>Nombre empresa</span>
                    <input type="text" name="company_name" value="{{ old('company_name', $settings['company_name'] ?? '') }}">
                </label>
                <label class="field">
                    <span>NIT</span>
                    <input type="text" name="company_nit" value="{{ old('company_nit', $settings['company_nit'] ?? '') }}">
                </label>
                <label class="field">
                    <span>Telefono</span>
                    <input type="text" name="company_phone" value="{{ old('company_phone', $settings['company_phone'] ?? '') }}">
                </label>
                <label class="field">
                    <span>Email</span>
                    <input type="text" name="company_email" value="{{ old('company_email', $settings['company_email'] ?? '') }}">
                </label>
                <label class="field" style="grid-column: span 2;">
                    <span>Direccion</span>
                    <input type="text" name="company_address" value="{{ old('company_address', $settings['company_address'] ?? '') }}">
                </label>
            </div>
            <div class="grid grid-2">
                <label class="field">
                    <span>Logo</span>
                    <input type="file" name="logo_file" accept=".jpg,.jpeg,.png,.webp,.svg">
                    @if(!empty($settings['logo_path']))
                        <div class="help" style="margin-top:6px;">
                            Actual: <a href="{{ asset('storage/' . ltrim((string) $settings['logo_path'], '/')) }}" target="_blank">Ver logo</a>
                        </div>
                        <div class="config-logo-preview">
                            <img src="{{ asset('storage/' . ltrim((string) $settings['logo_path'], '/')) }}" alt="{{ $settings['company_name'] ?? 'Logo empresa' }}">
                        </div>
                    @endif
                </label>
                <label class="field">
                    <span>Pie de pagina</span>
                    <textarea name="footer_text">{{ old('footer_text', $settings['footer_text'] ?? '') }}</textarea>
                </label>
            </div>
        </div>

        <div class="config-section">
            <div>
                <h3>Impresoras y formato</h3>
                <div class="help">Se guardan preferencias por tipo de documento. La seleccion fisica depende del navegador o del motor de impresion.</div>
            </div>
            <div class="grid grid-3">
                <label class="field">
                    <span>Impresora general</span>
                    <input type="text" name="printer_default" value="{{ old('printer_default', $settings['printer_default'] ?? '') }}" placeholder="Ej. HP LaserJet Oficina">
                </label>
                <label class="field">
                    <span>Impresora reportes</span>
                    <input type="text" name="printer_reports" value="{{ old('printer_reports', $settings['printer_reports'] ?? '') }}" placeholder="Ej. Epson Reportes">
                </label>
                <label class="field">
                    <span>Impresora tickets</span>
                    <input type="text" name="printer_tickets" value="{{ old('printer_tickets', $settings['printer_tickets'] ?? '') }}" placeholder="Ej. POS-80">
                </label>
                <label class="field">
                    <span>Papel ventas</span>
                    <select name="paper_sales">
                        @foreach($paperOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('paper_sales', $settings['paper_sales'] ?? 'A4') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    <span>Papel inventario</span>
                    <select name="paper_inventory">
                        @foreach($paperOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('paper_inventory', $settings['paper_inventory'] ?? 'A4') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    <span>Papel compras</span>
                    <select name="paper_purchases">
                        @foreach($paperOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('paper_purchases', $settings['paper_purchases'] ?? 'A4') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    <span>Papel cobranzas</span>
                    <select name="paper_collections">
                        @foreach($paperOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('paper_collections', $settings['paper_collections'] ?? 'A4') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    <span>Papel reportes</span>
                    <select name="paper_reports">
                        @foreach($paperOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('paper_reports', $settings['paper_reports'] ?? 'A4') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    <span>Papel POS / ticket</span>
                    <select name="paper_ticket">
                        @foreach($paperOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('paper_ticket', $settings['paper_ticket'] ?? '80mm') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
        </div>

        <div class="config-section">
            <div>
                <h3>Firmas</h3>
                <div class="help">Estas firmas se pueden mostrar al pie de reportes, cierres y documentos impresos.</div>
            </div>
            <div class="grid grid-3">
                @for($i = 0; $i < 3; $i++)
                    <div class="signature-card">
                        <label class="field">
                            <span>Nombre</span>
                            <input type="text" name="signature_{{ $i + 1 }}_name" value="{{ old('signature_' . ($i + 1) . '_name', $signatures[$i]['name'] ?? '') }}">
                        </label>
                        <label class="field">
                            <span>Cargo</span>
                            <input type="text" name="signature_{{ $i + 1 }}_role" value="{{ old('signature_' . ($i + 1) . '_role', $signatures[$i]['role'] ?? '') }}">
                        </label>
                    </div>
                @endfor
            </div>
        </div>

        <div class="config-section">
            <div>
                <h3>Cambio de gestion y migracion</h3>
                <div class="help">Parametros base para preparar el traspaso de saldos y la apertura de una nueva gestion.</div>
            </div>
            <div class="grid grid-3">
                <label class="field">
                    <span>Gestion actual</span>
                    <input type="text" name="gestion_actual" value="{{ old('gestion_actual', $yearChange['gestion_actual'] ?? '') }}">
                </label>
                <label class="field">
                    <span>Inicio gestion</span>
                    <input type="date" name="gestion_inicio" value="{{ old('gestion_inicio', $yearChange['gestion_inicio'] ?? '') }}">
                </label>
                <label class="field">
                    <span>Cierre gestion</span>
                    <input type="date" name="gestion_cierre" value="{{ old('gestion_cierre', $yearChange['gestion_cierre'] ?? '') }}">
                </label>
            </div>
            <div class="grid grid-2">
                <label class="check-card"><input type="checkbox" name="migrate_accounts_receivable" value="1" @checked(old('migrate_accounts_receivable', $yearChange['migrate_accounts_receivable'] ?? false))><span>Migrar cuentas por cobrar</span></label>
                <label class="check-card"><input type="checkbox" name="migrate_accounts_payable" value="1" @checked(old('migrate_accounts_payable', $yearChange['migrate_accounts_payable'] ?? false))><span>Migrar cuentas por pagar</span></label>
                <label class="check-card"><input type="checkbox" name="migrate_inventory_balances" value="1" @checked(old('migrate_inventory_balances', $yearChange['migrate_inventory_balances'] ?? false))><span>Migrar saldos de inventario</span></label>
                <label class="check-card"><input type="checkbox" name="migrate_cash_balances" value="1" @checked(old('migrate_cash_balances', $yearChange['migrate_cash_balances'] ?? false))><span>Migrar saldos de caja</span></label>
            </div>
            <label class="field">
                <span>Notas operativas para cambio de gestion</span>
                <textarea name="year_change_notes">{{ old('year_change_notes', $yearChange['notes'] ?? '') }}</textarea>
            </label>
        </div>

        <div class="actions">
            <button class="btn btn-primary" type="submit">Guardar configuracion</button>
        </div>
    </form>
</div>

<style>
    .config-section {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 14px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 14px;
    }
    .config-section h3 {
        margin: 0 0 4px;
    }
    .signature-card {
        border: 1px dashed var(--line);
        border-radius: 12px;
        padding: 12px;
        display: grid;
        gap: 10px;
    }
    .config-logo-preview {
        margin-top: 10px;
        padding: 12px;
        border: 1px dashed var(--line);
        border-radius: 12px;
        background: rgba(255,255,255,.03);
    }
    .config-logo-preview img {
        max-width: 180px;
        max-height: 96px;
        object-fit: contain;
        display: block;
    }
</style>
@endsection
