<?php
// app/Http/Resources/ApiResource.php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ApiResource extends JsonResource
{
    public static $wrap = null;

    public function toArray($request)
    {
        // Convertir automáticamente snake_case a camelCase
        $array = parent::toArray($request);
        $camelArray = [];

        foreach ($array as $key => $value) {
            $camelKey = str_replace('_', '', lcfirst(ucwords($key, '_')));
            $camelArray[$camelKey] = $value;
        }

        return $camelArray;
    }
}