<?php

/**
 * Firmas separadas para archivos de distribución. No instala ni extrae paquetes.
 */
class FirmaPaquetes
{
    private const DOMINIO = "GreenPower-CCSM-package-v1\0";
    private const TAMANO_MAXIMO = 67108864;

    private static function comprobarSodium(): void
    {
        if (!extension_loaded('sodium')) {
            throw new RuntimeException('La extensión PHP sodium es necesaria para verificar paquetes.');
        }
    }

    private static function huella(string $archivo): string
    {
        clearstatcache(true, $archivo);
        if (is_link($archivo) || !is_file($archivo) || !is_readable($archivo)) {
            throw new RuntimeException('El paquete no existe o no se puede leer.');
        }
        $tamano = filesize($archivo);
        if ($tamano === false || $tamano === 0 || $tamano > self::TAMANO_MAXIMO) {
            throw new RuntimeException('El paquete está vacío o supera el tamaño permitido.');
        }
        $huella = hash_file('sha256', $archivo, true);
        if ($huella === false) {
            throw new RuntimeException('No se pudo calcular la huella del paquete.');
        }
        return self::DOMINIO . $huella;
    }

    private static function decodificar(string $valor, int $longitud): string
    {
        $binario = base64_decode(trim($valor), true);
        if ($binario === false || strlen($binario) !== $longitud) {
            throw new InvalidArgumentException('La clave o la firma no tiene un formato válido.');
        }
        return $binario;
    }

    public static function generarClaves(): array
    {
        self::comprobarSodium();
        $par = sodium_crypto_sign_keypair();
        return [
            'privada' => base64_encode(sodium_crypto_sign_secretkey($par)),
            'publica' => base64_encode(sodium_crypto_sign_publickey($par)),
        ];
    }

    public static function firmar(string $archivo, string $clavePrivada): string
    {
        self::comprobarSodium();
        $clave = self::decodificar($clavePrivada, SODIUM_CRYPTO_SIGN_SECRETKEYBYTES);
        try {
            return base64_encode(sodium_crypto_sign_detached(self::huella($archivo), $clave));
        } finally {
            sodium_memzero($clave);
        }
    }

    public static function verificar(string $archivo, string $firma, string $clavePublica): bool
    {
        self::comprobarSodium();
        $firmaBinaria = self::decodificar($firma, SODIUM_CRYPTO_SIGN_BYTES);
        $clave = self::decodificar($clavePublica, SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES);
        return sodium_crypto_sign_verify_detached($firmaBinaria, self::huella($archivo), $clave);
    }
}
