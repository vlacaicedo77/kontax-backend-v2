<?php

namespace App\Services;

use App\Models\Usuario;
use App\Models\Menu;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class MenuService
{
    /**
     * Obtener menú jerárquico para un usuario
     */
    public function obtenerMenuUsuario(int $usuarioId): array
    {
        try {
            // Verificar usuario activo
            if (!Usuario::where('id', $usuarioId)->where('estado_usuario_id', 2)->exists()) {
                return $this->getEstructuraError('Usuario no activo');
            }

            $menus = $this->obtenerMenusUnicos($usuarioId);

            if ($menus->isEmpty()) {
                Log::warning('Usuario sin menús asignados', ['usuario_id' => $usuarioId]);
                return $this->getEstructuraError('Usuario no tiene menús asignados');
            }

            return [
                'estado' => 'OK',
                'menu' => $this->construirJerarquia($menus),
                'total' => $menus->count(),
                'timestamp' => now()->toIso8601String()
            ];

        } catch (\Exception $e) {
            Log::error('Error obteniendo menú: ' . $e->getMessage());
            return $this->getEstructuraError('Error al cargar el menú');
        }
    }

    private function obtenerMenusUnicos(int $usuarioId): Collection
    {
        return Menu::select([
                'm.id',
                'm.menu_padre_id',
                'm.etiqueta',
                'm.ruta',
                'm.tipo',
                'm.orden',
                'm.icono',
                DB::raw("COALESCE(NULLIF(m.ruta, ''), '#') as ruta_final")
            ])
            ->from('s_seguridad.menu as m')
            ->join('s_seguridad.perfiles_menu as pm', 'm.id', '=', 'pm.menu_id')
            ->join('s_seguridad.perfiles as p', 'pm.perfil_id', '=', 'p.id')
            ->join('s_seguridad.usuarios_perfiles as up', 'p.id', '=', 'up.perfil_id')
            ->where('up.usuario_id', $usuarioId)
            ->where('up.estado', 1)
            ->where('p.estado', 1)
            ->where('m.estado', 1)
            ->where('pm.estado', 1)
            ->distinct()
            ->orderBy('m.orden')
            ->orderBy('m.id')
            ->get();
    }

    private function construirJerarquia(Collection $menus): array
    {
        $menusPorPadre = [];
        foreach ($menus as $menu) {
            $padreId = $menu->menu_padre_id ?: 0;
            $menusPorPadre[$padreId][] = $menu;
        }

        return $this->construirArbolDesdeRaiz($menusPorPadre, 0);
    }

    private function construirArbolDesdeRaiz(array $menusPorPadre, $padreId): array
    {
        if (!isset($menusPorPadre[$padreId])) return [];

        $resultado = [];

        // Ordenar hijos
        usort($menusPorPadre[$padreId], function ($a, $b) {
            return $a->orden <=> $b->orden ?: $a->id <=> $b->id;
        });

        foreach ($menusPorPadre[$padreId] as $menu) {
            $item = [
                'idMenu' => (int) $menu->id,
                'etiqueta' => $menu->etiqueta,
                'ruta' => $menu->ruta_final ?? ($menu->ruta ?: '#'),
                'tipo' => (int) $menu->tipo,
                'orden' => (int) $menu->orden,
                'icono' => $menu->icono ?: 'dashboard',
                'esRaiz' => empty($menu->menu_padre_id)
            ];

            $hijos = $this->construirArbolDesdeRaiz($menusPorPadre, $menu->id);
            if (!empty($hijos)) {
                $item['hijos'] = $hijos;
            }

            $resultado[] = $item;
        }

        return $resultado;
    }

    private function getEstructuraError(string $mensaje = ''): array
    {
        return [
            'estado' => 'ERR',
            'menu' => [],
            'total' => 0,
            'mensaje' => $mensaje ?: 'Error al cargar el menú',
            'timestamp' => now()->toIso8601String()
        ];
    }
}