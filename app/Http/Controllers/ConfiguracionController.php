<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ConfiguracionController extends Controller
{
    public function index(): View
    {
        $settings = array_replace($this->defaults(), $this->storedSettings());

        return view('configuracion.index', [
            'settings' => $settings,
            'paperOptions' => $this->paperOptions(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:180'],
            'company_nit' => ['nullable', 'string', 'max:80'],
            'company_phone' => ['nullable', 'string', 'max:80'],
            'company_email' => ['nullable', 'string', 'max:180'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'logo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'footer_text' => ['nullable', 'string', 'max:1000'],
            'signature_1_name' => ['nullable', 'string', 'max:120'],
            'signature_1_role' => ['nullable', 'string', 'max:120'],
            'signature_2_name' => ['nullable', 'string', 'max:120'],
            'signature_2_role' => ['nullable', 'string', 'max:120'],
            'signature_3_name' => ['nullable', 'string', 'max:120'],
            'signature_3_role' => ['nullable', 'string', 'max:120'],
            'printer_default' => ['nullable', 'string', 'max:120'],
            'printer_reports' => ['nullable', 'string', 'max:120'],
            'printer_tickets' => ['nullable', 'string', 'max:120'],
            'paper_sales' => ['nullable', 'string', 'max:40'],
            'paper_inventory' => ['nullable', 'string', 'max:40'],
            'paper_purchases' => ['nullable', 'string', 'max:40'],
            'paper_collections' => ['nullable', 'string', 'max:40'],
            'paper_reports' => ['nullable', 'string', 'max:40'],
            'paper_ticket' => ['nullable', 'string', 'max:40'],
            'gestion_actual' => ['nullable', 'string', 'max:40'],
            'gestion_inicio' => ['nullable', 'date'],
            'gestion_cierre' => ['nullable', 'date'],
            'migrate_accounts_receivable' => ['nullable', 'boolean'],
            'migrate_accounts_payable' => ['nullable', 'boolean'],
            'migrate_inventory_balances' => ['nullable', 'boolean'],
            'migrate_cash_balances' => ['nullable', 'boolean'],
            'year_change_notes' => ['nullable', 'string', 'max:4000'],
        ]);

        if (! Schema::hasTable('system_settings')) {
            return back()->with('warning', 'Primero ejecuta la migracion de configuracion del sistema.');
        }

        $current = array_replace($this->defaults(), $this->storedSettings());
        if ($request->hasFile('logo_file')) {
            if (! empty($current['logo_path'])) {
                Storage::disk('public')->delete((string) $current['logo_path']);
            }
            $data['logo_path'] = $request->file('logo_file')->store('configuracion', 'public');
        }

        $data['signatures'] = [
            ['name' => trim((string) ($data['signature_1_name'] ?? '')), 'role' => trim((string) ($data['signature_1_role'] ?? ''))],
            ['name' => trim((string) ($data['signature_2_name'] ?? '')), 'role' => trim((string) ($data['signature_2_role'] ?? ''))],
            ['name' => trim((string) ($data['signature_3_name'] ?? '')), 'role' => trim((string) ($data['signature_3_role'] ?? ''))],
        ];

        $data['year_change'] = [
            'gestion_actual' => $data['gestion_actual'] ?? '',
            'gestion_inicio' => $data['gestion_inicio'] ?? null,
            'gestion_cierre' => $data['gestion_cierre'] ?? null,
            'migrate_accounts_receivable' => $request->boolean('migrate_accounts_receivable'),
            'migrate_accounts_payable' => $request->boolean('migrate_accounts_payable'),
            'migrate_inventory_balances' => $request->boolean('migrate_inventory_balances'),
            'migrate_cash_balances' => $request->boolean('migrate_cash_balances'),
            'notes' => trim((string) ($data['year_change_notes'] ?? '')),
        ];

        unset(
            $data['logo_file'],
            $data['signature_1_name'],
            $data['signature_1_role'],
            $data['signature_2_name'],
            $data['signature_2_role'],
            $data['signature_3_name'],
            $data['signature_3_role'],
            $data['gestion_actual'],
            $data['gestion_inicio'],
            $data['gestion_cierre'],
            $data['migrate_accounts_receivable'],
            $data['migrate_accounts_payable'],
            $data['migrate_inventory_balances'],
            $data['migrate_cash_balances'],
            $data['year_change_notes'],
        );

        SystemSetting::setMany($data);

        return back()->with('success', 'Configuracion actualizada correctamente.');
    }

    private function defaults(): array
    {
        return [
            'company_name' => 'Sistema Comercial',
            'company_nit' => '',
            'company_phone' => '',
            'company_email' => '',
            'company_address' => '',
            'logo_path' => '',
            'footer_text' => 'Documento generado por el sistema.',
            'signatures' => [
                ['name' => '', 'role' => 'Elaborado por'],
                ['name' => '', 'role' => 'Revisado por'],
                ['name' => '', 'role' => 'Autorizado por'],
            ],
            'printer_default' => '',
            'printer_reports' => '',
            'printer_tickets' => '',
            'paper_sales' => 'A4',
            'paper_inventory' => 'A4',
            'paper_purchases' => 'A4',
            'paper_collections' => 'A4',
            'paper_reports' => 'A4',
            'paper_ticket' => '80mm',
            'year_change' => [
                'gestion_actual' => (string) now()->year,
                'gestion_inicio' => now()->startOfYear()->toDateString(),
                'gestion_cierre' => now()->endOfYear()->toDateString(),
                'migrate_accounts_receivable' => true,
                'migrate_accounts_payable' => true,
                'migrate_inventory_balances' => true,
                'migrate_cash_balances' => true,
                'notes' => '',
            ],
        ];
    }

    private function paperOptions(): array
    {
        return [
            'A4' => 'A4',
            'LETTER' => 'Carta',
            'LEGAL' => 'Oficio / Legal',
            'A5' => 'A5',
            '80mm' => 'Ticket 80mm',
            '58mm' => 'Ticket 58mm',
        ];
    }

    private function storedSettings(): array
    {
        return Schema::hasTable('system_settings') ? SystemSetting::allAsMap() : [];
    }
}
