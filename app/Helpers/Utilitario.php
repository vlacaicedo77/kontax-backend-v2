<?php
// app/Helpers/Utilitario.php

namespace App\Helpers;

class Utilitario
{
    /**
     * Valida una cédula ecuatoriana
     */
    public static function validarCedula(string $cedula): array
    {
        $mensaje = '';
        $resultado = "OK";

        // Validar la longitud de la cadena
        if (strlen($cedula) !== 10) {
            $resultado = "ERR";
            $mensaje = "La Cédula debe tener 10 dígitos";
        }
        // Validar que la cadena tenga solamente dígitos
        elseif (!ctype_digit($cedula)) {
            $resultado = "ERR";
            $mensaje = "Todos los caracteres de la Cédula deben ser dígitos";
        }
        // Validar el código de provincia
        elseif (intval(substr($cedula, 0, 2)) <= 0 || intval(substr($cedula, 0, 2)) > 24) {
            $resultado = "ERR";
            $mensaje = "El código de provincia (" . substr($cedula, 0, 2) . ") de la cédula no es válido";
        }
        // Validación del tercer dígito
        elseif (intval(substr($cedula, 2, 1)) < 0 || intval(substr($cedula, 2, 1)) > 6) {
            $resultado = "ERR";
            $mensaje = "Tercer dígito de la cédula inválido";
        }
        // Validación de dígito verificador
        elseif (!self::digitoVerificadorCedula($cedula)) {
            $resultado = "ERR";
            $mensaje = "Fallo en verificación de dígito verificador";
        } else {
            $resultado = "OK";
            $mensaje = "Cédula válida";
        }

        return [
            "resultado" => $resultado,
            "mensaje" => $mensaje,
        ];
    }

    /**
     * Valida un RUC ecuatoriano
     */
    public static function validarRUC(string $ruc): array
    {
        $mensaje = '';
        $resultado = "OK";
        $tipo = "";

        // Validar la longitud de la cadena
        if (strlen($ruc) !== 13) {
            $resultado = "ERR";
            $mensaje = "El RUC debe tener 13 dígitos";
        }
        // Validar que la cadena tenga solamente dígitos
        elseif (!ctype_digit($ruc)) {
            $resultado = "ERR";
            $mensaje = "Todos los caracteres del RUC deben ser números";
        }
        // Validar el código de provincia
        elseif (intval(substr($ruc, 0, 2)) <= 0 || intval(substr($ruc, 0, 2)) > 24) {
            $resultado = "ERR";
            $mensaje = "El código de provincia (" . substr($ruc, 0, 2) . ") del RUC no es válido";
        }
        // Validación del tercer dígito y dígito verificador
        else {
            switch (intval(substr($ruc, 2, 1))) {
                case 0:
                case 1:
                case 2:
                case 3:
                case 4:
                case 5:
                    if (!self::digitoVerificadorCedula($ruc)) {
                        $resultado = "ERR";
                        $mensaje = "Fallo en verificación de dígito verificador";
                        $tipo = "RNA";
                    } else {
                        $resultado = "OK";
                        $mensaje = "RUC Natural";
                        $tipo = "RNA";
                    }
                    break;
                case 6:
                    if (!self::digitoVerificadorRUCPublico($ruc)) {
                        $resultado = "ERR";
                        $mensaje = "Fallo en verificación de dígito verificador";
                        $tipo = "RPU";
                    } else {
                        $resultado = "OK";
                        $mensaje = "RUC Público Válido";
                        $tipo = "RPU";
                    }
                    break;
                case 9:
                    // Actualmente no hay validación para sociedades porque tienen una numeración especial.
                    $resultado = "OK";
                    $mensaje = "RUC Jurídico Válido";
                    $tipo = "RJU";
                    break;
                default:
                    $resultado = "ERR";
                    $mensaje = "Tercer dígito del RUC inválido";
                    break;
            }
        }

        return [
            "resultado" => $resultado,
            "mensaje" => $mensaje,
            "tipo" => $tipo,
        ];
    }

    /**
     * Mapea el tipo de RUC a los códigos del sistema
     */
    public static function mapearTipoRUC(string $tipoRUC): int
    {
        $mapeoTipos = [
            'RNA' => 2, // RUC Natural
            'RPU' => 4, // RUC Público
            'RJU' => 3  // RUC Jurídico
        ];

        if (!isset($mapeoTipos[$tipoRUC])) {
            throw new \Exception('Tipo de RUC no identificado: ' . $tipoRUC);
        }

        return $mapeoTipos[$tipoRUC];
    }

    /**
     * Dígito verificador para cédula
     */
    private static function digitoVerificadorCedula(string $numero): bool
    {
        $suma = 0;
        $longitud = strlen($numero);

        // Para cédula, usamos los primeros 9 dígitos
        $digitos = substr($numero, 0, 9);

        for ($i = 0; $i < strlen($digitos); $i++) {
            $digito = intval($digitos[$i]);
            if ($i % 2 === 0) {
                $digito *= 2;
                if ($digito > 9) {
                    $digito -= 9;
                }
            }
            $suma += $digito;
        }

        $digitoVerificador = (10 - ($suma % 10)) % 10;
        return $digitoVerificador == intval(substr($numero, 9, 1));
    }

    /**
     * Dígito verificador para RUC público
     */
    private static function digitoVerificadorRUCPublico(string $numero): bool
    {
        $coeficientes = [3, 2, 7, 6, 5, 4, 3, 2];
        $suma = 0;

        // Usamos los primeros 8 dígitos del RUC
        $digitos = substr($numero, 0, 8);

        for ($i = 0; $i < 8; $i++) {
            $suma += intval($digitos[$i]) * $coeficientes[$i];
        }

        $residuo = $suma % 11;
        $digitoVerificador = ($residuo === 0) ? 0 : 11 - $residuo;

        return $digitoVerificador == intval(substr($numero, 8, 1));
    }
}
