<?php

namespace Tests\Unit\Support;

use App\Support\PixQr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * O EMV do Pix vira PNG em base64. Vazio ou só espaços não vira imagem.
 */
class PixQrTest extends TestCase
{
    private const EMV = '00020126580014br.gov.bcb.pix0136b76aa9c2-2ec4-4110-954e-ebfe34f05b61520400005303986540510.005802BR5912TESTPVBWOSBE6009Sao Paulo62240520mpqrinter715936942186304C3C0';

    private const PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";

    public function test_an_emv_becomes_a_base64_png(): void
    {
        $encoded = PixQr::base64(self::EMV);

        $this->assertIsString($encoded);
        $this->assertMatchesRegularExpression('/\A[A-Za-z0-9+\/]+={0,2}\z/', $encoded);

        $bytes = base64_decode($encoded, true);

        $this->assertIsString($bytes);
        $this->assertStringStartsWith(self::PNG_SIGNATURE, $bytes);

        $info = getimagesizefromstring($bytes);

        $this->assertIsArray($info);
        $this->assertSame(IMAGETYPE_PNG, $info[2]);
    }

    public function test_different_payloads_do_not_share_an_image(): void
    {
        $this->assertNotSame(PixQr::base64(self::EMV), PixQr::base64(self::EMV.'1'));
    }

    public function test_a_url_is_encoded_as_text(): void
    {
        $encoded = PixQr::base64('https://qr.example/pix');

        $this->assertIsString($encoded);

        $bytes = base64_decode($encoded, true);

        $this->assertIsString($bytes);
        $this->assertStringStartsWith(self::PNG_SIGNATURE, $bytes);
    }

    /** @return array<string, array{string}> */
    public static function blank(): array
    {
        return [
            'vazia' => [''],
            'espaços' => ['   '],
            'tab e quebra' => [" \n\t\r "],
        ];
    }

    #[DataProvider('blank')]
    public function test_a_blank_string_does_not_become_an_image(string $emv): void
    {
        $this->assertNull(PixQr::base64($emv));
    }
}
