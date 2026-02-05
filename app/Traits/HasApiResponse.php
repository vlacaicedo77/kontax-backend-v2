<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait HasApiResponse
{
    protected function successResponse($data, $message = 'éxito', $code = 200): JsonResponse
    {
        $response = [
            'estado' => 'OK',
            'mensaje' => $message
        ];

        $response['resultado'] = $data;

        return response()->json($response, $code);
    }

    protected function errorResponse($message, $code = 500, $errors = null): JsonResponse
    {
        $response = [
            'estado' => 'ERR',
            'mensaje' => $message
        ];

        if ($errors) {
            $response['errores'] = $errors;
        }

        return response()->json($response, $code);
    }

    protected function createdResponse($data, $message = null): JsonResponse
    {
        return $this->successResponse($data, $message, 201);
    }

    protected function updatedResponse($data, $message = null): JsonResponse
    {
        return $this->successResponse($data, $message, 200);
    }

    protected function deletedResponse($message = null): JsonResponse
    {
        return response()->json([
            'estado' => 'OK',
            'mensaje' => $message
        ], 200);
    }

    protected function notFoundResponse($message = 'Registro no encontrado'): JsonResponse
    {
        return $this->errorResponse($message, 404);
    }

    protected function validationErrorResponse($errors): JsonResponse
    {
        return $this->errorResponse('Error de validación', 400, $errors);
    }

    protected function paginatedResponse($data, $pagination): JsonResponse
    {
        $response = [
            'estado' => 'OK',
            'mensaje' => 'éxito'
        ];

        $response['resultado'] = $data;
        $response['paginacion'] = $pagination;

        return response()->json($response);
    }
}
