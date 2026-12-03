<?php

namespace App\Services;

use App\Models\Setting;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use InvalidArgumentException;

class PromptPayService
{
    public const DEFAULT_PROMPTPAY_ID = '0658401328';
    public const DEFAULT_ACCOUNT_NAME = 'ร้านชุดพยาบาล มินลดา';

    /**
     * ดึงหมายเลขพร้อมเพย์จาก Settings (ค่าเริ่มต้น 0658401328)
     */
    public function getConfiguredPromptPayId(): string
    {
        $value = trim((string) Setting::get('promptpay_id', self::DEFAULT_PROMPTPAY_ID));

        return $value !== '' ? $value : self::DEFAULT_PROMPTPAY_ID;
    }

    /**
     * ดึงชื่อบัญชีพร้อมเพย์จาก Settings
     */
    public function getConfiguredAccountName(): string
    {
        $value = trim((string) Setting::get('promptpay_name', self::DEFAULT_ACCOUNT_NAME));

        return $value !== '' ? $value : self::DEFAULT_ACCOUNT_NAME;
    }

    /**
     * จัดรูปแบบเบอร์พร้อมเพย์สำหรับแสดงผลบนหน้าจอ เช่น 065-840-1328
     */
    public function formatDisplayId(string $id): string
    {
        $digits = preg_replace('/\D/', '', $id) ?? '';

        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . '-' . substr($digits, 6, 4);
        }

        if (strlen($digits) === 13) {
            return substr($digits, 0, 1) . '-'
                . substr($digits, 1, 4) . '-'
                . substr($digits, 5, 5) . '-'
                . substr($digits, 10, 2) . '-'
                . substr($digits, 12, 1);
        }

        return trim($id);
    }

    /**
     * แปลงหมายเลขปลายทางพร้อมเพย์เป็น Sub-tag และ Value ตามมาตรฐาน ธปท.
     *
     * @return array{sub_tag: string, value: string}
     */
    public function sanitizeTarget(string $target): array
    {
        $digits = preg_replace('/\D/', '', $target) ?? '';

        // เบอร์โทรศัพท์มือถือ 10 หลัก (0XXXXXXXXX -> 0066XXXXXXXXX)
        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return [
                'sub_tag' => '01',
                'value' => '0066' . substr($digits, 1),
            ];
        }

        // เบอร์โทรขึ้นต้นด้วย 66 (11 หลัก)
        if (strlen($digits) === 11 && str_starts_with($digits, '66')) {
            return [
                'sub_tag' => '01',
                'value' => '00' . $digits,
            ];
        }

        // เบอร์โทรรูปแบบ 0066XXXXXXXXX (13 หลัก)
        if (strlen($digits) === 13 && str_starts_with($digits, '0066')) {
            return [
                'sub_tag' => '01',
                'value' => $digits,
            ];
        }

        // เลขบัตรประชาชน หรือ เลขประจำตัวผู้เสียภาษี 13 หลัก
        if (strlen($digits) === 13) {
            return [
                'sub_tag' => '02',
                'value' => $digits,
            ];
        }

        // E-Wallet ID 15 หลัก
        if (strlen($digits) === 15) {
            return [
                'sub_tag' => '03',
                'value' => $digits,
            ];
        }

        throw new InvalidArgumentException('รูปแบบหมายเลขพร้อมเพย์ไม่ถูกต้อง (รองรับเบอร์โทร 10 หลัก, เลข 13 หลัก หรือ E-Wallet 15 หลัก)');
    }

    /**
     * สร้าง Payload มาตรฐาน EMVCo PromptPay (Dynamic QR เมื่อมียอดเงิน เพื่อล็อคยอดในแอปธนาคาร)
     */
    public function generatePayload(string $target, ?float $amount = null): string
    {
        $sanitized = $this->sanitizeTarget($target);
        $isDynamic = $amount !== null && $amount > 0;

        $merchantAccountInfo = $this->tlv('00', 'A000000677010111')
            . $this->tlv($sanitized['sub_tag'], $sanitized['value']);

        $payload = $this->tlv('00', '01')
            . $this->tlv('01', $isDynamic ? '12' : '11')
            . $this->tlv('29', $merchantAccountInfo)
            . $this->tlv('58', 'TH')
            . $this->tlv('53', '764');

        if ($isDynamic) {
            $formattedAmount = number_format(round($amount, 2), 2, '.', '');
            $payload .= $this->tlv('54', $formattedAmount);
        }

        $payloadWithCrcPrefix = $payload . '6304';

        return $payloadWithCrcPrefix . $this->crc16($payloadWithCrcPrefix);
    }

    /**
     * คำนวณ Checksum แบบ CRC-16/CCITT-FALSE (poly 0x1021, init 0xFFFF)
     */
    public function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $len = strlen($data);

        for ($i = 0; $i < $len; $i++) {
            $crc ^= (ord($data[$i]) << 8);
            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /**
     * สร้างรูปภาพ PromptPay QR Code เป็น SVG Data URI (พื้นขาว โมดูลดำ ขอบ Quietzone 4)
     */
    public function generateQrDataUri(string $target, ?float $amount = null): string
    {
        $payload = $this->generatePayload($target, $amount);

        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'outputBase64' => true,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
            'drawLightModules' => true,
            'connectPaths' => false,
        ]);

        return (new QRCode($options))->render($payload);
    }

    private function tlv(string $tag, string $value): string
    {
        return sprintf('%s%02d%s', $tag, strlen($value), $value);
    }
}
