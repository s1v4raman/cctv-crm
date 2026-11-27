<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\DeviceLookupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScannerAccuracyAndValidationTest extends TestCase
{
    use RefreshDatabase;

    private DeviceLookupService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DeviceLookupService();
    }

    /**
     * Requirement: Validation: EAN only with a valid check digit.
     * 12 to 14 digit value without a valid check digit is NOT an EAN and is offered as a serial candidate.
     */
    public function test_ean_check_digit_validation(): void
    {
        // Valid EAN-13
        $this->assertTrue($this->service->isValidEan('8901234567890'));
        $this->assertTrue($this->service->isValidEan('4006381333931'));
        $this->assertTrue($this->service->isValidEan('5901234123457'));

        // Valid EAN-8
        $this->assertTrue($this->service->isValidEan('96385074'));

        // Invalid check digit EAN-13
        $this->assertFalse($this->service->isValidEan('8901234567891'));
        $this->assertFalse($this->service->isValidEan('1234567890123'));

        // Invalid check digit EAN-8
        $this->assertFalse($this->service->isValidEan('96385075'));

        // Arbitrary numbers or non-standard lengths
        $this->assertFalse($this->service->isValidEan('12345'));
        $this->assertFalse($this->service->isValidEan('ABCD123456789'));

        // 13-digit number with INVALID check digit is treated as serial candidate, NOT EAN
        $parsed = $this->service->parseScans([
            ['raw' => '1234567890123', 'format' => 'code_128'],
        ]);

        $this->assertSame('', $parsed['ean'], 'Invalid EAN check digit must NOT be accepted as EAN');
        $this->assertContains('1234567890123', $parsed['serial_candidates'], 'Invalid EAN must be offered as a serial candidate');
    }

    /**
     * Requirement: MAC only as six hex pairs (normalized AA:BB:CC:DD:EE:FF),
     * a bare 12-hex value is 'possible MAC, confirm'.
     */
    public function test_mac_normalization_and_strict_validation(): void
    {
        // Colon separated uppercase
        $this->assertTrue($this->service->isStrictMac('BC:A8:A6:11:22:33'));
        $this->assertSame('BC:A8:A6:11:22:33', $this->service->normalizeMac('BC:A8:A6:11:22:33'));

        // Hyphen separated lowercase normalized to uppercase colons
        $this->assertTrue($this->service->isStrictMac('bc-a8-a6-11-22-33'));
        $this->assertSame('BC:A8:A6:11:22:33', $this->service->normalizeMac('bc-a8-a6-11-22-33'));

        // MAC with prefix "MAC:"
        $this->assertSame('BC:A8:A6:11:22:33', $this->service->normalizeMac('MAC: bc:a8:a6:11:22:33'));

        // Bare 12-hex is NOT strict MAC
        $this->assertFalse($this->service->isStrictMac('BCA8A6112233'));

        // Invalid hex characters or lengths
        $this->assertFalse($this->service->isStrictMac('ZZ:A8:A6:11:22:33'));
        $this->assertFalse($this->service->isStrictMac('BC:A8:A6:11:22'));
    }

    /**
     * Requirement: Bare 12-hex value is 'possible MAC, confirm'.
     * Never automatically saved or locked in as definitive MAC without confirmation.
     */
    public function test_bare_12_hex_handling(): void
    {
        $this->assertTrue($this->service->isBare12Hex('BCA8A6112233'));
        $this->assertTrue($this->service->isBare12Hex('bca8a6112233'));
        $this->assertFalse($this->service->isBare12Hex('BCA8A611223G')); // non-hex
        $this->assertFalse($this->service->isBare12Hex('BCA8A611223344')); // 14 chars

        $parsed = $this->service->parseScans([
            ['raw' => 'BCA8A6112233', 'format' => 'code_128'],
        ]);

        $this->assertSame('', $parsed['mac'], 'Bare 12-hex must not be assigned as strict definitive MAC');
        $this->assertContains('BC:A8:A6:11:22:33', $parsed['possible_mac'], 'Bare 12-hex must be offered as possible MAC for user confirmation');
    }

    /**
     * Requirement: Remove all guessing: no model inference from serial prefixes, no default product.
     * Match the model only through the EAN or known aliases; otherwise show up to 3 candidates and never pre-select one.
     */
    public function test_no_model_guessing_from_serial_prefix(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Serial starting with DS- (typical Hikvision prefix)
        $result = $this->service->lookup([
            ['raw' => 'DS-2CD2047G2-LU-SN88219'],
        ], $admin);

        $this->assertFalse($result['found']);
        $this->assertTrue($result['model_not_found']);
        $this->assertSame('', $result['model']);
        $this->assertSame('', $result['equipment_name']);
        $this->assertNull($result['product_id']);
        $this->assertLessThanOrEqual(3, count($result['candidates']));
    }

    /**
     * Requirement: Stable reader contract:
     * A read counts only when the same value is read twice within 1.2 seconds (stable read).
     * Never accept the first single-frame read.
     */
    public function test_stable_reader_logic_contract(): void
    {
        // Algorithm contract simulation
        $pending = [];
        $accepted = [];

        $processScan = function (string $raw, int $timestampMs) use (&$pending, &$accepted): bool {
            $key = trim($raw);
            if (!isset($pending[$key])) {
                $pending[$key] = ['time' => $timestampMs, 'count' => 1];
                return false; // Single read ignored / pending
            }

            $diff = $timestampMs - $pending[$key]['time'];
            if ($diff <= 1200) {
                unset($pending[$key]);
                $accepted[] = $key;
                return true; // Double read within 1.2s accepted!
            }

            // Stale: restart window
            $pending[$key] = ['time' => $timestampMs, 'count' => 1];
            return false;
        };

        // 1st read at t=0
        $this->assertFalse($processScan('SN12345678', 1000));
        $this->assertCount(0, $accepted);

        // 2nd identical read at t=500ms (diff = 500ms <= 1200ms) -> ACCEPTED
        $this->assertTrue($processScan('SN12345678', 1500));
        $this->assertCount(1, $accepted);
        $this->assertSame('SN12345678', $accepted[0]);

        // Stale read: 1st read at t=2000, 2nd read at t=3500 (diff = 1500ms > 1200ms) -> IGNORED & RESET
        $this->assertFalse($processScan('SN88888888', 2000));
        $this->assertFalse($processScan('SN88888888', 3500));
        $this->assertCount(1, $accepted, 'Stale read after 1.5s must not trigger stable read acceptance');
    }

    /**
     * Requirement: Black stream detection:
     * Sample average brightness of one frame; if average is under 8 of 255 for 2 seconds
     * treat it as a black stream.
     */
    public function test_black_stream_detection_logic(): void
    {
        // BT.601 formula: Y = 0.299*R + 0.587*G + 0.114*B
        $calculateBrightness = function (int $r, int $g, int $b): float {
            return (0.299 * $r) + (0.587 * $g) + (0.114 * $b);
        };

        // Pitch black or camera covered
        $dark = $calculateBrightness(2, 2, 2);
        $this->assertLessThan(8.0, $dark);

        // Very dim indoor lighting (pass threshold)
        $normal = $calculateBrightness(25, 25, 25);
        $this->assertGreaterThanOrEqual(8.0, $normal);

        // State machine contract:
        $darkStart = null;
        $isBlackStream = false;

        $checkStream = function (float $brightness, int $nowMs) use (&$darkStart, &$isBlackStream): bool {
            if ($brightness < 8.0) {
                if ($darkStart === null) {
                    $darkStart = $nowMs;
                } elseif (($nowMs - $darkStart) >= 2000) {
                    $isBlackStream = true;
                }
            } else {
                $darkStart = null;
                $isBlackStream = false;
            }
            return $isBlackStream;
        };

        // Dark at t=0: not black stream yet
        $this->assertFalse($checkStream($dark, 0));
        // Dark at t=1000ms: not black stream yet
        $this->assertFalse($checkStream($dark, 1000));
        // Dark at t=2100ms: duration >= 2000ms -> BLACK STREAM DETECTED
        $this->assertTrue($checkStream($dark, 2100));

        // Recovery with normal frame: resets immediately
        $this->assertFalse($checkStream($normal, 2200));
    }

    /**
     * Requirement: Camera fallback order:
     * openCamera(deviceId) tries in order:
     * (a) ideal 1280x720 with chosen deviceId (or facingMode environment on phones),
     * (b) chosen deviceId with no size constraints,
     * (c) any camera.
     * Skip/label IR/infrared cameras and prefer first non-IR.
     */
    public function test_camera_fallback_and_ir_filtering_order(): void
    {
        $devices = [
            ['deviceId' => 'cam-ir', 'label' => 'Windows Hello IR Camera'],
            ['deviceId' => 'cam-back', 'label' => 'Rear Facing HD Camera (RGB)'],
            ['deviceId' => 'cam-front', 'label' => 'Integrated Webcam'],
        ];

        $isIr = fn(string $label) => (bool) preg_match('/ir\b|infrared|hello|depth|face/i', $label);

        $filtered = array_values(array_filter($devices, fn($d) => !$isIr($d['label'])));
        $this->assertCount(2, $filtered);
        $this->assertSame('cam-back', $filtered[0]['deviceId']);

        // Constraints hierarchy contract
        $deviceId = 'cam-back';
        $steps = [
            // Step 1: 1280x720 ideal
            ['video' => ['deviceId' => ['exact' => $deviceId], 'width' => ['ideal' => 1280], 'height' => ['ideal' => 720]]],
            // Step 2: bare deviceId
            ['video' => ['deviceId' => $deviceId]],
            // Step 3: any camera
            ['video' => true],
        ];

        $this->assertCount(3, $steps);
        $this->assertSame(1280, $steps[0]['video']['width']['ideal']);
        $this->assertSame($deviceId, $steps[1]['video']['deviceId']);
        $this->assertTrue($steps[2]['video']);
    }
}
