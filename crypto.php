<?php
// Stream XOR demonstratif: HMAC-SHA256 menghasilkan keystream per blok.
function stream_xor(string $data, string $key, string $nonce): string {
    $stream = '';
    for ($i=0; strlen($stream)<strlen($data); $i++) {
        $stream .= hash_hmac('sha256', $nonce . pack('N', $i), $key, true);
    }
    return $data ^ substr($stream, 0, strlen($data));
}
function encrypt_contact(array $data, string $key): array {
    $nonce = random_bytes(16);
    return [bin2hex($nonce), base64_encode(stream_xor(json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $key, $nonce))];
}
function decrypt_contact(string $nonce, string $cipher, string $key): array {
    return json_decode(stream_xor(base64_decode($cipher, true), $key, hex2bin($nonce)), true, 512, JSON_THROW_ON_ERROR);
}
