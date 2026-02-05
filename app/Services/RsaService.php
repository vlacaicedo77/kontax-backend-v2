<?php
// app/Services/RsaService.php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class RsaService
{
    private $privateKey;
    private $publicKey;

    public function __construct()
    {
        try {
            // Cargar la clave privada
            $privateKeyPem = config('clave_privada.llave_privada');

            // Eliminar saltos de línea extra si existen
            $privateKeyPem = $this->normalizarClavePEM($privateKeyPem);

            // Cargar la clave privada con OpenSSL
            $this->privateKey = openssl_pkey_get_private($privateKeyPem);

            if ($this->privateKey === false) {
                throw new Exception('No se pudo cargar la clave privada RSA: ' . openssl_error_string());
            }

            // Opcional: también cargar la clave pública si necesitas encriptar
            $publicKeyPem = config('clave_privada.llave_publica');
            $publicKeyPem = $this->normalizarClavePEM($publicKeyPem);

            $this->publicKey = openssl_pkey_get_public($publicKeyPem);

        } catch (Exception $e) {
            Log::error('Error al cargar las claves RSA: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Desencriptar password del cliente usando RSA
     */
    public function desencriptarPassword(string $passwordEncriptada): ?string
    {
        try {
            // Decodificar base64
            $passwordBinaria = base64_decode($passwordEncriptada);

            if ($passwordBinaria === false) {
                Log::error('Error al decodificar base64 password');
                return null;
            }

            // Desencriptar con la clave privada
            $resultado = openssl_private_decrypt(
                $passwordBinaria,
                $passwordDesencriptada,
                $this->privateKey,
                OPENSSL_PKCS1_PADDING
            );

            if ($resultado === false) {
                Log::error('Error al desencriptar password RSA: ' . openssl_error_string());
                return null;
            }

            return $passwordDesencriptada;

        } catch (Exception $e) {
            Log::error('Error al desencriptar password: ' . $e->getMessage(), [
                'exception' => $e,
                'password_encriptada_length' => strlen($passwordEncriptada)
            ]);
            return null;
        }
    }

    /**
     * Encriptar datos con la clave pública (si necesitas)
     */
    public function encriptarConClavePublica(string $datos): ?string
    {
        try {
            $resultado = openssl_public_encrypt(
                $datos,
                $datosEncriptados,
                $this->publicKey,
                OPENSSL_PKCS1_PADDING
            );

            if ($resultado === false) {
                Log::error('Error al encriptar con clave pública: ' . openssl_error_string());
                return null;
            }

            return base64_encode($datosEncriptados);

        } catch (Exception $e) {
            Log::error('Error al encriptar datos: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Verificar si la password encriptada es válida
     */
    public function esPasswordEncriptadaValida(string $passwordEncriptada): bool
    {
        $desencriptada = $this->desencriptarPassword($passwordEncriptada);

        return $desencriptada !== null && strlen($desencriptada) > 0;
    }

    /**
     * Normalizar clave PEM (manejar saltos de línea)
     */
    private function normalizarClavePEM(string $clavePem): string
    {
        // Si la clave ya tiene formato PEM, dejarla como está
        if (strpos($clavePem, '-----BEGIN') !== false) {
            return $clavePem;
        }

        // Si viene como string con \r\n, asegurarnos de que tenga saltos de línea
        $clavePem = str_replace('\r\n', "\r\n", $clavePem);
        $clavePem = str_replace('\n', "\n", $clavePem);

        return $clavePem;
    }

    /**
     * Método para debug: verificar que la clave se cargó correctamente
     */
    public function verificarConfiguracion(): bool
    {
        try {
            // Datos de prueba
            $testData = "test_rsa_123";

            // Encriptar con clave pública
            $encriptado = $this->encriptarConClavePublica($testData);

            if (!$encriptado) {
                return false;
            }

            // Desencriptar con clave privada
            $desencriptado = $this->desencriptarPassword($encriptado);

            return $desencriptado === $testData;

        } catch (Exception $e) {
            Log::error('Error verificando configuración RSA: ' . $e->getMessage());
            return false;
        }
    }
}