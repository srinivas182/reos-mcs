<?php

declare(strict_types=1);

use App\Sso\SamlClient;
use App\Sso\SsoProblem;

/* S23.17: xmlseclibs 4 has no RSA key-size cap (GHSA-c6f7-963g-57x7); oversized keys are refused first. */

function samlWithModulus(int $bytes): string
{
    $modulus = base64_encode(random_bytes($bytes));

    return base64_encode('<samlp:Response xmlns:samlp="urn:oasis:names:tc:SAML:2.0:protocol" xmlns:ds="http://www.w3.org/2000/09/xmldsig#"><ds:KeyInfo><ds:KeyValue><ds:RSAKeyValue><ds:Modulus>'.$modulus.'</ds:Modulus><ds:Exponent>AQAB</ds:Exponent></ds:RSAKeyValue></ds:KeyValue></ds:KeyInfo></samlp:Response>');
}

it('refuses a response carrying a key over 8192 bits', function () {
    SamlClient::refuseUnsafe(samlWithModulus(4096));
})->throws(SsoProblem::class);

it('refuses an oversized or garbled response', function (string $response) {
    SamlClient::refuseUnsafe($response);
})->throws(SsoProblem::class)->with([
    'oversized' => fn () => base64_encode(str_repeat('a', 600_000)),
    'not base64' => fn () => '<not base64>',
]);

it('lets a normal response through to the signature check', function () {
    SamlClient::refuseUnsafe(samlWithModulus(256));

    expect(true)->toBeTrue();
});
