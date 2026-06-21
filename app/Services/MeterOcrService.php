<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use thiagoalessio\TesseractOCR\TesseractOCR;

/**
 * Verifies a worker's meter reading against a photo of the meter display.
 *
 * The browser crops the image to the guide rectangle before sending it here,
 * so this service receives only the digit strip — no full meter face.
 *
 * Engine priority (each falls through to the next on failure):
 *   1. FastAPI OCR service  — EasyOCR model loaded in RAM, ~0.3–0.5 s/image.
 *                             Best for production under load. Enabled via
 *                             EASYOCR_SERVER_URL=http://127.0.0.1:8100
 *   2. EasyOCR subprocess   — Spawns python3 ocr.py per request, ~1–3 s/image.
 *                             Good for single-server setups without FastAPI.
 *                             Enabled via EASYOCR_ENABLED=true.
 *   3. Tesseract            — Classic OCR, always available as last resort.
 *
 * Async usage (recommended for production):
 *   Call verify() from MeterReadingController only for the live AJAX preview.
 *   For the actual reading submission, dispatch ProcessMeterOcr job and call
 *   verifyFromPath() from within the job — this keeps web requests at ~10 ms.
 */
class MeterOcrService
{
    private const LEVENSHTEIN_TOLERANCE      = 1;
    private const LEVENSHTEIN_TOLERANCE_LONG = 2; // for 6+ significant digits
    private const MIN_CANDIDATE_LENGTH        = 4;

    /**
     * Digit pairs that 7-segment displays commonly confuse.
     * A substitution between any pair in this list costs 0 in segmentLevenshtein(),
     * so e.g. OCR reading 1 instead of 7 does NOT count as an error.
     */
    private const SEGMENT_CONFUSION = [
        ['1', '7'], // 7 lacks the middle bar that 1 also lacks
        ['0', '8'], // 8 is 0 with the middle bar lit
        ['0', '6'], // 6 is 0 with top-right segment off
        ['5', '6'], // 5 and 6 differ by only one segment
        ['3', '8'], // 3 is 8 without left segments
    ];

    public const RESULT_PASS         = 'pass';
    public const RESULT_FAIL         = 'fail';
    public const RESULT_UNVERIFIABLE = 'unverifiable';

    // ─────────────────────────────────────────────────────────────────────────
    // Public API
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Verify from an UploadedFile (used by the live AJAX debug endpoint).
     */
    public function verify(UploadedFile $image, string $workerInput): array
    {
        return $this->verifyFromPath($image->getPathname(), $workerInput);
    }

    /**
     * Verify with full debug metadata — used by the debug tool only.
     * Returns engine name, raw OCR text, and all candidates in addition
     * to the normal result fields.
     */
    public function verifyDebug(UploadedFile $image, string $workerInput): array
    {
        return $this->verifyFromPath($image->getPathname(), $workerInput, debug: true);
    }

    /**
     * Verify from an absolute file path.
     *
     * Used by ProcessMeterOcr job so the job can pass the persisted temp path
     * without needing to reconstruct an UploadedFile object.
     */
    public function verifyFromPath(string $imagePath, string $workerInput, bool $debug = false): array
    {
        ['sequences' => $sequences, 'engine' => $engine, 'raw' => $raw, 'candidates' => $candidates]
            = $this->extractDigitSequences($imagePath, $debug);

        Log::info('MeterOcrService: sequences', ['engine' => $engine, 'sequences' => $sequences]);

        if (empty($sequences)) {
            return $this->unverifiable('No digits could be extracted from the image.', $engine, $raw, $candidates);
        }

        $workerDigits = preg_replace('/[^0-9]/', '', $workerInput);
        if (empty($workerDigits)) {
            return $this->unverifiable('Worker input contains no digits.', $engine, $raw, $candidates);
        }

        $best = $this->findBestCandidate($workerDigits, $sequences);

        Log::info('MeterOcrService: best candidate', ['worker' => $workerDigits, 'candidate' => $best]);

        if ($best === null) {
            return $this->unverifiable('Could not identify a meter reading in the image.', $engine, $raw, $candidates);
        }

        $workerNormLen    = strlen(ltrim($workerDigits, '0') ?: '0');
        $candidateNormLen = strlen(ltrim($best, '0') ?: '0');
        if ($candidateNormLen < (int) ($workerNormLen / 2)) {
            return $this->unverifiable(
                "OCR captured a partial reading ({$best}). Image may be blurry — flagged for supervisor review.",
                $engine, $raw, $candidates
            );
        }

        if ($this->isMatch($workerDigits, $best)) {
            return [
                'result'     => self::RESULT_PASS,
                'extracted'  => $best,
                'message'    => "Reading verified. Photo shows {$best}.",
                'engine'     => $engine,
                'raw'        => $raw,
                'candidates' => $candidates,
            ];
        }

        return [
            'result'     => self::RESULT_FAIL,
            'extracted'  => $best,
            'message'    => "The photo shows {$best} but you entered {$workerDigits}. Please ensure the photo clearly shows the meter display.",
            'engine'     => $engine,
            'raw'        => $raw,
            'candidates' => $candidates,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Extraction — three-tier engine cascade
    // ─────────────────────────────────────────────────────────────────────────

    private function extractDigitSequences(string $path, bool $debug = false): array
    {
        $raws   = [];
        $engine = 'none';

        // ── Tier 1: FastAPI service (EasyOCR model warm in RAM) ───────────────
        $serverUrl = config('services.easyocr.server_url');
        if ($serverUrl) {
            $result = $this->callFastApiServer($serverUrl, $path, $debug);
            if ($result !== null) {
                Log::info('MeterOcrService: FastAPI result', ['digits' => $result['digits']]);
                $engine = 'easyocr-fastapi';
                return [
                    'sequences'  => $this->parseSequences($result['digits']),
                    'engine'     => $engine,
                    'raw'        => $result['raw'],
                    'candidates' => $result['candidates'],
                ];
            }
            Log::info('MeterOcrService: FastAPI unavailable, trying subprocess.');
        }

        // ── Tier 2: EasyOCR subprocess (cold start, ~1–3 s) ──────────────────
        $easyOcrEnabled = (bool) config('services.easyocr.enabled', true);
        if ($easyOcrEnabled) {
            $digits = $this->runEasyOcrSubprocess($path);
            if ($digits !== null) {
                Log::info('MeterOcrService: subprocess result', ['digits' => $digits]);
                $engine = 'easyocr-subprocess';
                return [
                    'sequences'  => $this->parseSequences($digits),
                    'engine'     => $engine,
                    'raw'        => $digits,
                    'candidates' => $this->parseSequences($digits),
                ];
            }
            Log::info('MeterOcrService: subprocess unavailable, falling back to Tesseract.');
        }

        // ── Tier 3: Tesseract (always available as last resort) ───────────────
        if (! $this->tesseractAvailable()) {
            Log::warning('MeterOcrService: No OCR engine available.');
            return ['sequences' => [], 'engine' => 'none', 'raw' => '', 'candidates' => []];
        }

        $engine       = 'tesseract';
        $normalPath   = $this->preprocessImage($path, false);
        $invertedPath = $this->preprocessImage($path, true);

        foreach ([
            [$invertedPath, 7],
            [$normalPath,   7],
            [$invertedPath, 6],
            [$normalPath,   6],
            [$path,         7],
        ] as [$target, $psm]) {
            if ($target) {
                $raws[] = $this->runTesseract($target, $psm);
            }
        }

        foreach ([$normalPath, $invertedPath] as $tmp) {
            if ($tmp && file_exists($tmp)) @unlink($tmp);
        }

        $combined = implode(' ', array_filter($raws));
        Log::info('MeterOcrService: Tesseract raw', ['combined' => $combined]);

        return [
            'sequences'  => $this->parseSequences($combined),
            'engine'     => $engine,
            'raw'        => $combined,
            'candidates' => $this->parseSequences($combined),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Engine implementations
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Call the FastAPI OCR microservice (ocr_server.py running via uvicorn).
     * Returns ['digits'=>..., 'raw'=>..., 'candidates'=>[...]] on success, null on failure.
     */
    private function callFastApiServer(string $serverUrl, string $imagePath, bool $debug = false): ?array
    {
        try {
            $response = Http::timeout(10)
                ->post(rtrim($serverUrl, '/') . '/predict', [
                    'image_path' => $imagePath,
                    'debug'      => $debug,
                ]);

            if ($response->successful()) {
                return [
                    'digits'     => (string)  ($response->json('digits',     '')),
                    'raw'        => (string)  ($response->json('raw',        '')),
                    'candidates' => (array)   ($response->json('candidates', [])),
                ];
            }

            Log::warning('MeterOcrService: FastAPI non-200', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return null;

        } catch (\Throwable $e) {
            Log::warning('MeterOcrService: FastAPI request failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Spawn python3 ocr.py as a subprocess (cold start each call).
     * Slower than FastAPI but requires no persistent process.
     *
     * Returns the digit string on success, null on any failure.
     */
    private function runEasyOcrSubprocess(string $imagePath): ?string
    {
        $python = config('services.easyocr.python_path', 'python3');
        $script = config('services.easyocr.script_path', base_path('scripts/ocr.py'));

        if (! file_exists($script)) {
            Log::warning('MeterOcrService: ocr.py not found', ['path' => $script]);
            return null;
        }

        if (! $this->pythonAvailable($python)) {
            return null;
        }

        $cmd    = escapeshellarg($python) . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($imagePath);
        $output = shell_exec($cmd . ' 2>/dev/null');

        if ($output === null) {
            Log::warning('MeterOcrService: subprocess shell_exec returned null.');
            return null;
        }

        $output = trim($output);

        if ($output === 'EASYOCR_NOT_AVAILABLE') {
            Log::warning('MeterOcrService: easyocr Python package not installed.');
            return null;
        }

        return $output;
    }

    /**
     * Run Tesseract with a given PSM mode.
     */
    private function runTesseract(string $path, int $psm): string
    {
        $ocr = new TesseractOCR($path);

        $tesseractPath = config('services.tesseract.path');
        $dataPath      = config('services.tesseract.data_path');

        if ($tesseractPath) $ocr->executable($tesseractPath);
        if ($dataPath)      $ocr->tessdataDir($dataPath);

        $ocr->lang('eng')
            ->oem(1)
            ->psm($psm)
            ->allowlist(array_merge(range(0, 9)));

        try {
            return $ocr->run();
        } catch (\Throwable $e) {
            Log::warning('MeterOcrService: Tesseract pass failed', [
                'psm'   => $psm,
                'error' => $e->getMessage(),
            ]);
            return '';
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Image preprocessing (Tesseract path only)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Scale up, grayscale, contrast-enhance, sharpen, optionally invert, pad.
     * No cropping — the browser already cropped to the guide rectangle.
     */
    private function preprocessImage(string $sourcePath, bool $invert = false): ?string
    {
        try {
            $info = @getimagesize($sourcePath);
            if (! $info) return null;

            $src = match ($info[2]) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($sourcePath),
                IMAGETYPE_PNG  => @imagecreatefrompng($sourcePath),
                IMAGETYPE_WEBP => @imagecreatefromwebp($sourcePath),
                default        => null,
            };
            if (! $src) return null;

            $origW = imagesx($src);
            $origH = imagesy($src);

            $maxW    = 1200;
            $scale   = ($origW > 0 && $origW < $maxW) ? min(4.0, $maxW / $origW) : 1.0;
            $scaledW = (int) round($origW * $scale);
            $scaledH = (int) round($origH * $scale);
            $scaled  = imagecreatetruecolor($scaledW, $scaledH);
            imagecopyresampled($scaled, $src, 0, 0, 0, 0, $scaledW, $scaledH, $origW, $origH);
            imagedestroy($src);

            imagefilter($scaled, IMG_FILTER_GRAYSCALE);
            imagefilter($scaled, IMG_FILTER_CONTRAST, -30);

            $sharpen = [[-1,-1,-1],[-1,16,-1],[-1,-1,-1]];
            $div     = array_sum(array_map('array_sum', $sharpen));
            imageconvolution($scaled, $sharpen, $div ?: 1, 0);

            if ($invert) {
                imagefilter($scaled, IMG_FILTER_NEGATE);
            }

            $w = imagesx($scaled);
            $h = imagesy($scaled);
            $pad    = 20;
            $padded = imagecreatetruecolor($w + $pad * 2, $h + $pad * 2);
            $white  = imagecolorallocate($padded, 255, 255, 255);
            imagefill($padded, 0, 0, $white);
            imagecopy($padded, $scaled, $pad, $pad, 0, 0, $w, $h);
            imagedestroy($scaled);

            $tempPath = sys_get_temp_dir() . '/meter_ocr_' . uniqid() . '.png';
            imagepng($padded, $tempPath);

            if (app()->isLocal()) {
                $suffix = $invert ? 'inverted' : 'normal';
                imagepng($padded, storage_path("app/ocr-debug-last-{$suffix}.png"));
                if (! $invert) {
                    imagepng($padded, storage_path('app/ocr-debug-last.png'));
                }
            }

            imagedestroy($padded);
            return $tempPath;

        } catch (\Throwable $e) {
            Log::warning('MeterOcrService: preprocessing failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Matching logic (unchanged)
    // ─────────────────────────────────────────────────────────────────────────

    private function parseSequences(string $combined): array
    {
        $sequences = [];
        preg_match_all('/[0-9]{' . self::MIN_CANDIDATE_LENGTH . ',}/', $combined, $matches);
        foreach ($matches[0] as $seq) {
            $sequences[$seq] = $seq;
        }
        return array_values($sequences);
    }

    private function isConfusedPair(string $a, string $b): bool
    {
        if ($a === $b) return true;
        foreach (self::SEGMENT_CONFUSION as [$x, $y]) {
            if (($a === $x && $b === $y) || ($a === $y && $b === $x)) return true;
        }
        return false;
    }

    /**
     * Levenshtein distance where substituting a known 7-segment look-alike pair
     * costs 0 instead of 1.
     */
    private function segmentLevenshtein(string $a, string $b): int
    {
        $aLen = strlen($a);
        $bLen = strlen($b);

        $dp = [];
        for ($i = 0; $i <= $aLen; $i++) $dp[$i][0] = $i;
        for ($j = 0; $j <= $bLen; $j++) $dp[0][$j] = $j;

        for ($i = 1; $i <= $aLen; $i++) {
            for ($j = 1; $j <= $bLen; $j++) {
                $cost = $this->isConfusedPair($a[$i - 1], $b[$j - 1]) ? 0 : 1;
                $dp[$i][$j] = min(
                    $dp[$i - 1][$j] + 1,
                    $dp[$i][$j - 1] + 1,
                    $dp[$i - 1][$j - 1] + $cost
                );
            }
        }

        return $dp[$aLen][$bLen];
    }

    private function findBestCandidate(string $workerDigits, array $sequences): ?string
    {
        $workerNorm    = ltrim($workerDigits, '0') ?: '0';
        $workerLen     = strlen($workerNorm);
        $bestCandidate = null;
        $bestDistance  = PHP_INT_MAX;

        usort($sequences, fn($a, $b) =>
            strlen(ltrim($b, '0') ?: '0') - strlen(ltrim($a, '0') ?: '0')
        );

        foreach ($sequences as $seq) {
            $seqNorm = ltrim($seq, '0') ?: '0';
            $seqLen  = strlen($seqNorm);

            if ($seqNorm === $workerNorm) return $seq;

            if ($seqLen === $workerLen) {
                $d = $this->segmentLevenshtein($workerNorm, $seqNorm);
                if ($d < $bestDistance) { $bestDistance = $d; $bestCandidate = $seq; }
                continue;
            }

            if ($seqLen > $workerLen) {
                for ($i = 0; $i <= $seqLen - $workerLen; $i++) {
                    $d = $this->segmentLevenshtein($workerNorm, substr($seqNorm, $i, $workerLen));
                    if ($d < $bestDistance) { $bestDistance = $d; $bestCandidate = $seq; }
                }
                continue;
            }

            if ($workerLen - $seqLen <= 3) {
                $d = $this->segmentLevenshtein($workerNorm, str_pad($seqNorm, $workerLen, '0', STR_PAD_LEFT));
                if ($d < $bestDistance) { $bestDistance = $d; $bestCandidate = $seq; }
                for ($digit = 0; $digit <= 9; $digit++) {
                    $d = $this->segmentLevenshtein($workerNorm, str_pad($seqNorm . $digit, $workerLen, '0', STR_PAD_LEFT));
                    if ($d < $bestDistance) { $bestDistance = $d; $bestCandidate = $seq; }
                }
            }
        }

        return $bestCandidate;
    }

    private function tolerance(string $digits): int
    {
        return strlen(ltrim($digits, '0') ?: '0') >= 6
            ? self::LEVENSHTEIN_TOLERANCE_LONG
            : self::LEVENSHTEIN_TOLERANCE;
    }

    private function isMatch(string $workerDigits, string $candidate): bool
    {
        $workerNorm    = ltrim($workerDigits, '0') ?: '0';
        $candidateNorm = ltrim($candidate, '0') ?: '0';
        $tol           = $this->tolerance($workerNorm);

        if ($workerNorm === $candidateNorm) return true;

        $wLen = strlen($workerNorm);
        $cLen = strlen($candidateNorm);

        if ($wLen === $cLen) {
            return $this->segmentLevenshtein($workerNorm, $candidateNorm) <= $tol;
        }

        if ($cLen > $wLen) {
            for ($i = 0; $i <= $cLen - $wLen; $i++) {
                if ($this->segmentLevenshtein($workerNorm, substr($candidateNorm, $i, $wLen)) <= $tol) return true;
            }
            return false;
        }

        if ($wLen - $cLen <= 2) {
            for ($d = 0; $d <= 9; $d++) {
                if ($this->segmentLevenshtein($workerNorm, str_pad($candidateNorm . $d, $wLen, '0', STR_PAD_LEFT)) <= $tol) return true;
            }
            if ($this->segmentLevenshtein($workerNorm, str_pad($candidateNorm, $wLen, '0', STR_PAD_LEFT)) <= $tol) return true;
        }

        return false;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Availability checks
    // ─────────────────────────────────────────────────────────────────────────

    private function tesseractAvailable(): bool
    {
        $path = config('services.tesseract.path', 'tesseract');
        return PHP_OS_FAMILY === 'Windows'
            ? file_exists($path)
            : ! empty(shell_exec('which ' . escapeshellarg($path) . ' 2>/dev/null'));
    }

    private function pythonAvailable(string $python): bool
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $found = shell_exec('where ' . escapeshellarg($python) . ' 2>nul');
        } else {
            $found = shell_exec('which ' . escapeshellarg($python) . ' 2>/dev/null');
        }
        return ! empty(trim((string) $found));
    }

    private function unverifiable(string $message, string $engine = 'unknown', string $raw = '', array $candidates = []): array
    {
        return [
            'result'     => self::RESULT_UNVERIFIABLE,
            'extracted'  => null,
            'message'    => $message,
            'engine'     => $engine,
            'raw'        => $raw,
            'candidates' => $candidates,
        ];
    }
}
