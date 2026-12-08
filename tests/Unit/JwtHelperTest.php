<?php

namespace Tests\Unit;

use App\Core\JwtHelper;
use PHPUnit\Framework\TestCase;

class JwtHelperTest extends TestCase
{
    public function test_sign_and_verify_hs256_token(): void
    {
        $secret = 'test-secret-key';
        $token = JwtHelper::sign([
            'sub' => 1,
            'email' => 'admin@kostgriya.test',
            'role' => 'admin',
        ], 3600, $secret);

        $this->assertCount(3, explode('.', $token));

        $payload = JwtHelper::verify($token, $secret);
        $this->assertIsArray($payload);
        $this->assertSame(1, $payload['sub']);
        $this->assertSame('admin@kostgriya.test', $payload['email']);
        $this->assertSame('admin', $payload['role']);
    }

    public function test_verify_returns_null_for_expired_invalid_or_malformed_tokens(): void
    {
        $secret = 'test-secret-key';

        // Expired token
        $expired = JwtHelper::sign([
            'sub' => 1,
            'iat' => time() - 7200,
            'exp' => time() - 10,
        ], 3600, $secret);

        $this->assertNull(JwtHelper::verify($expired, $secret));
        $this->assertNull(JwtHelper::verify($expired . 'tamper', $secret));
        $this->assertNull(JwtHelper::verify('', $secret));
        $this->assertNull(JwtHelper::verify(null, $secret));
        $this->assertNull(JwtHelper::verify('not.a.valid.jwt.token', $secret));
        $this->assertNull(JwtHelper::verify('abc', $secret));

        $valid = JwtHelper::sign(['sub' => 1], 3600, $secret);
        $this->assertNull(JwtHelper::verify($valid, 'wrong-secret'));
    }

    public function test_extract_bearer_token_without_warnings(): void
    {
        $this->assertSame('abc.def.ghi', JwtHelper::extractBearerToken('Bearer abc.def.ghi'));
        $this->assertSame('abc.def.ghi', JwtHelper::extractBearerToken('bearer   abc.def.ghi'));
        $this->assertNull(JwtHelper::extractBearerToken(null));
        $this->assertNull(JwtHelper::extractBearerToken(''));
        $this->assertNull(JwtHelper::extractBearerToken('Basic xyz'));
    }
}
