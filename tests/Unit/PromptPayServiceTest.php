<?php

namespace Tests\Unit;

use App\Services\PromptPayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromptPayServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PromptPayService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PromptPayService();
    }

    public function test_crc16_ccitt_false_matches_standard_vector(): void
    {
        $this->assertEquals('29B1', $this->service->crc16('123456789'));
    }

    public function test_sanitize_phone_converts_to_thailand_0066_format(): void
    {
        $sanitized = $this->service->sanitizeTarget('0658401328');

        $this->assertEquals('01', $sanitized['sub_tag']);
        $this->assertEquals('0066658401328', $sanitized['value']);
        $this->assertEquals('065-840-1328', $this->service->formatDisplayId('0658401328'));
    }

    public function test_generate_payload_locks_amount_for_single_xl_shirt(): void
    {
        $payload = $this->service->generatePayload('0658401328', 750.00);

        // Dynamic QR (tag 01 = 12) + Merchant tag 29 (0066658401328) + TH + THB + Amount 750.00
        $this->assertStringStartsWith('000201010212', $payload);
        $this->assertStringContainsString('29370016A00000067701011101130066658401328', $payload);
        $this->assertStringContainsString('5802TH53037645406750.00', $payload);
        $this->assertMatchesRegularExpression('/6304[0-9A-F]{4}$/', $payload);

        // Verify CRC matches last 4 chars
        $bodyWithCrcPrefix = substr($payload, 0, -4);
        $crc = substr($payload, -4);
        $this->assertEquals($this->service->crc16($bodyWithCrcPrefix), $crc);
    }

    public function test_generate_payload_for_multiple_items_sum_1300(): void
    {
        $payload = $this->service->generatePayload('0658401328', 1300.00);

        $this->assertStringStartsWith('000201010212', $payload);
        $this->assertStringContainsString('54071300.00', $payload);
    }

    public function test_generate_static_payload_without_amount(): void
    {
        $payload = $this->service->generatePayload('0658401328', null);

        $this->assertStringStartsWith('000201010211', $payload);
        $this->assertStringNotContainsString('530376454', $payload);
    }

    public function test_generate_qr_data_uri_produces_valid_base64_svg(): void
    {
        $dataUri = $this->service->generateQrDataUri('0658401328', 750.00);

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $dataUri);
        $encoded = substr($dataUri, strlen('data:image/svg+xml;base64,'));
        $decoded = base64_decode($encoded, true);
        $this->assertNotFalse($decoded);
        $this->assertStringContainsString('<svg', $decoded);
        $this->assertStringContainsString('</svg>', $decoded);
    }
}
