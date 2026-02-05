<?php
// config/clave_privada.php

return [
    'clave_privada_jwt' => '9Nqn7OMxBTDZ+LTR/DZVnYRZgWsYtxXHF0DHCsZJdk4=',
    'expiracion_jwt' => 7200, // segundos (2 horas) (30)
    'tiempo_maximo_inactividad' => 1800, // segundos (30 minutos) (60)
    'tiempo_renovacion_automatica' => 1800, // segundos (30 minutos) (25)
    'algoritmo_hash' => 'sha256',

    'llave_publica' => env('RSA_PUBLIC_KEY', '-----BEGIN PUBLIC KEY-----
MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQDqCu4CWPQSy/E7ECJ4AMDhkAev
HCK6owf8GTVnbGMdLadqRoLJEAboemDIdlbhs2IMBMsB8veCVCJcN13+I7hvbOlW
rUfNuEG8zkxsk4pDVEMgpxqZsPGXXa5TgJ1mGfI8KikrunpCVrPhNfFEI361Z3p9
i0AH7/Z4UydjOnGvwwIDAQAB
-----END PUBLIC KEY-----'),

    'llave_privada' => env('RSA_PRIVATE_KEY', '-----BEGIN RSA PRIVATE KEY-----
MIICXAIBAAKBgQDqCu4CWPQSy/E7ECJ4AMDhkAevHCK6owf8GTVnbGMdLadqRoLJ
EAboemDIdlbhs2IMBMsB8veCVCJcN13+I7hvbOlWrUfNuEG8zkxsk4pDVEMgpxqZ
sPGXXa5TgJ1mGfI8KikrunpCVrPhNfFEI361Z3p9i0AH7/Z4UydjOnGvwwIDAQAB
AoGACLMHTccIq3oxKUTcQyGkCb5Uysl88PsGXPSC66k3tenwgx7D1b1mxFVoK4ta
h2Enj9LNyPDDCnEeJddZAw1I2ak8HOlrzyJaTlQDc1W4w+g9PnD07nJ1Mqm7JVZ4
d+VWzCHEWBe1VatpVV9nwqmTxVZQMJiWF53ysB0glyayo6ECQQD3GMWgzfK4ufCl
mWj+KoetTbAam9M1/sJ9hy12e/3aPdBqe+shOJTNdytHFCrwgIjgF1GvsalQjTEY
/fEzFsmvAkEA8nm/IJPcCDTqLmW8a1PKrfviPEWrOJGcPUh0ei1ZWKS2g4PcjBNL
F9gpdGtiM5Pvxx8v+sz7ach7yrExXi6ELQJADzSuDLw/wJBot7geFu4FFWwfdzO5
pqv7yf/Ek3MD5ydAqRzhFlVGCvLXbfNWxSATzD6DH12+fp+BsvkFm9A+LwJBAMNG
4XIvIklJtD/hlzkoplYwQSchRJ+uRRHlxEiRNR96p7KLA5ecAiIV6Gzl/pRjU/wd
Vdq6MtAise+vfH7JH5ECQGW4cKCSLv5ZueMKVDo+7T/loveiY0N4eLjTzoqM7BX5
3hZmLOqihk5PoZDldRWc3+qCGLbbRcUnwLMUJiAMjiU=
-----END RSA PRIVATE KEY-----'),

    'clave_privada_email' => 'kla89sdksf893ls3',
    'expiracion_token_email' => 28800,
    'numero_intentos_error_password' => 5,
    'tiempo_bloqueo_error_password' => 1800,
    'dias_caducidad_password' => 180,
];