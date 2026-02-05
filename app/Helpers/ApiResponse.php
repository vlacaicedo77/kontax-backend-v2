<?php
// app/Helpers/ApiResponse.php
namespace App\Helpers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApiResponse
{
    /**
     * Respuesta exitosa estándar
     */
    public static function success($data, int $code = 200): JsonResponse
    {
        $response = [
            'estado' => 'OK',
            'mensaje' => 'éxito'
        ];

        $response['resultado'] = $data;

        return response()->json($response, $code);
    }

    /**
     * Respuesta paginada
     */
    public static function paginated($data, array $pagination): JsonResponse
    {
        $response = [
            'estado' => 'OK',
            'mensaje' => 'éxito'
        ];

        $response['resultado'] = $data;
        $response['paginacion'] = $pagination;

        return response()->json($response);
    }

    /**
     * Respuesta de error con logging
     */
    public static function error(string $message, int $code = 500, Throwable $exception = null): JsonResponse
    {
        $logMessage = 'Error en API: ' . $message;

        if ($exception) {
            $logMessage .= PHP_EOL . 'Excepción: ' . $exception->getMessage();
            $logMessage .= PHP_EOL . 'Archivo: ' . $exception->getFile();
            $logMessage .= PHP_EOL . 'Línea: ' . $exception->getLine();

            if ($code >= 500) {
                $logMessage .= PHP_EOL . 'Trace: ' . $exception->getTraceAsString();
            }
        }

        // Solo loguear errores de servidor con más detalle
        if ($code >= 500) {
            Log::error($logMessage);
        } else {
            Log::warning($logMessage);
        }

        // Para producción, no mostrar detalles del error
        $responseMessage = $message;
        if (config('app.debug') && $exception) {
            $responseMessage .= ' - ' . $exception->getMessage();
        }

        return response()->json([
            'estado' => 'ERR',
            'mensaje' => $responseMessage
        ], $code);
    }

    /**
     * Respuesta de recurso no encontrado
     */
    public static function notFound(string $message = 'Recurso no encontrado'): JsonResponse
    {
        return self::error($message, 404);
    }

    /**
     * Respuesta de validación fallida
     */
    public static function validationError(array $errors, string $message = 'Error de validación'): JsonResponse
    {
        return response()->json([
            'estado' => 'ERR',
            'mensaje' => $message,
            'errores' => $errors
        ], 422);
    }

    /**
     * Respuesta de creación exitosa
     */
    public static function created($data = null, string $message = 'creado'): JsonResponse
    {
        $response = [
            'estado' => 'OK',
            'mensaje' => $message,
        ];

        if ($data) {
            $response['resultado'] = $data;
        }

        return response()->json($response, 201);
    }

    /**
     * Respuesta de actualización exitosa
     */
    public static function updated($data = null, string $message = 'actualizado'): JsonResponse
    {
        $response = [
            'estado' => 'OK',
            'mensaje' => $message,
        ];

        if ($data) {
            $response['resultado'] = $data;
        }

        return response()->json($response);
    }

    /**
     * Respuesta de eliminación exitosa
     */
    public static function deleted(string $message = 'eliminado'): JsonResponse
    {
        return response()->json([
            'estado' => 'OK',
            'mensaje' => $message,
        ]);
    }
}
