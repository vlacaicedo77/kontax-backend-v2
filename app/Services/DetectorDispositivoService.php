<?php
// app/Services/DetectorDispositivoService.php

namespace App\Services;

use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;

class DetectorDispositivoService
{
    private Agent $agent;

    public function __construct()
    {
        $this->agent = new Agent();
    }

    /**
     * Obtener información del cliente
     */
    public function obtenerInformacionCliente(Request $request): array
    {
        $this->agent->setUserAgent($request->userAgent());

        return [
            'ip_conexion' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'dispositivo' => $this->detectarDispositivo(),
            'sistema_operativo' => $this->agent->platform(),
            'navegador' => $this->agent->browser(),
            'es_movil' => $this->agent->isMobile(),
            'es_tablet' => $this->agent->isTablet(),
            'es_escritorio' => $this->agent->isDesktop(),
        ];
    }

    /**
     * Detectar tipo de dispositivo
     */
    private function detectarDispositivo(): string
    {
        if ($this->agent->isTablet()) {
            return 'Tablet';
        }

        if ($this->agent->isMobile()) {
            return 'Móvil';
        }

        return 'Escritorio';
    }
}