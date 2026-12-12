<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\GraduationTicket;
use App\Models\KonsumsiRecord;
use App\Models\Mahasiswa;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class KonsumsiService
{
    public const ERROR_ALL_DONE = 'ERROR_KONSUMSI_ALL_DONE';
    public const ERROR_TERLALU_CEPAT = 'ERROR_KONSUMSI_TERLALU_CEPAT';

    /**
     * Error code constants
     */
    private const ERROR_CODES = [
        'empty_qr' => 'ERROR_EMPTY_QR',
        'qr_too_long' => 'ERROR_QR_TOO_LONG',
        'decryption_exception' => 'ERROR_DECRYPTION_EXCEPTION',
        'decryption_failed' => 'ERROR_DECRYPTION_FAILED',
        'missing_fields' => 'ERROR_MISSING_FIELDS',
        'invalid_role' => 'ERROR_INVALID_ROLE',
        'ticket_not_found' => 'ERROR_TICKET_NOT_FOUND',
        'ticket_expired' => 'ERROR_TICKET_EXPIRED',
        'konsumsi_pagi_duplicate' => 'ERROR_KONSUMSI_PAGI_DUPLICATE',
        'konsumsi_siang_duplicate' => 'ERROR_KONSUMSI_SIANG_DUPLICATE',
        'konsumsi_all_done' => 'ERROR_KONSUMSI_ALL_DONE',
        'database' => 'ERROR_DATABASE',
        'event_not_active' => 'ERROR_EVENT_NOT_ACTIVE',
        'invalid_event' => 'ERROR_INVALID_EVENT',
    ];

    protected QRCodeService $qrCodeService;
    protected ScannerCacheService $cacheService;

    public function __construct(
        QRCodeService $qrCodeService,
        ScannerCacheService $cacheService
    ) {
        $this->qrCodeService = $qrCodeService;
        $this->cacheService = $cacheService;
    }

    /**
     * Record konsumsi for a mahasiswa from QR code
     * First scan = pagi, second scan = siang
     *
     * @param string $qrData Encrypted QR code data
     * @param User|null $scanner User who performed the scan
     * @return array Response array with keys: success, message, data, reason
     */
    public function recordKonsumsi(string $qrData, ?User $scanner = null): array
    {
        try {
            // Validate QR code
            $validation = $this->validateQRCode($qrData);
            if (!$validation['valid']) {
                return [
                    'success' => false,
                    'message' => $this->getErrorMessage($validation['reason']),
                    'data' => null,
                    'reason' => $validation['reason'],
                ];
            }

            $ticketId = $validation['ticket_id'];
            $ticket = $validation['ticket'];

            // Begin database transaction
            return DB::transaction(function () use ($ticketId, $scanner, $ticket) {
                $ticket = GraduationTicket::with(['mahasiswa', 'graduationEvent'])
                    ->whereKey($ticketId)
                    ->lockForUpdate()
                    ->first();

                if (!$ticket) {
                    return [
                        'success' => false,
                        'message' => $this->getErrorMessage(self::ERROR_CODES['ticket_not_found']),
                        'data' => null,
                        'reason' => self::ERROR_CODES['ticket_not_found'],
                    ];
                }

                // Hanya satu jatah (siang): scan pertama dicatat, scan berikutnya ditolak netral.
                if (! config('scanner.konsumsi_pagi')) {
                    return $this->catatSatuJatah($ticket, $scanner);
                }

                // Determine which scan this is (pagi or siang)
                $isPagiScan = is_null($ticket->konsumsi_pagi_at);
                $isSiangScan = !is_null($ticket->konsumsi_pagi_at) && is_null($ticket->konsumsi_siang_at);

                if ($isPagiScan) {
                    // First scan = pagi
                    $ticket->update([
                        'konsumsi_pagi_at' => now(),
                        'konsumsi_pagi_by' => $scanner?->id,
                    ]);

                    Log::info('Konsumsi pagi recorded', [
                        'ticket_id' => $ticketId,
                        'mahasiswa_id' => $ticket->mahasiswa_id,
                        'scanner_id' => $scanner?->id,
                    ]);

                    return [
                        'success' => true,
                        'message' => '✓ ' . ($ticket->mahasiswa->nama ?? 'Mahasiswa') . ' - Konsumsi Pagi',
                        'data' => [
                            'ticket_id' => $ticketId,
                            'mahasiswa_id' => $ticket->mahasiswa_id,
                            'mahasiswa_nama' => $ticket->mahasiswa->nama,
                            'mahasiswa_npm' => $ticket->mahasiswa->npm,
                            'scanned_at' => now()->format('Y-m-d H:i:s'),
                            'scanned_by' => $scanner?->name,
                            'type' => 'pagi',
                        ],
                        'reason' => 'success',
                    ];
                } elseif ($isSiangScan) {
                    // Jatah siang baru bisa diambil setelah jeda, supaya QR yang tertahan
                    // di depan kamera tidak menghabiskan dua jatah sekaligus.
                    $bolehSiang = $ticket->konsumsi_pagi_at->copy()
                        ->addMinutes((int) config('scanner.konsumsi_jeda_menit', 60));

                    if (now()->lt($bolehSiang)) {
                        return [
                            'success' => false,
                            'message' => ($ticket->mahasiswa->nama ?? 'Wisudawan') . ' sudah mengambil konsumsi pagi pukul '
                                . $ticket->konsumsi_pagi_at->format('H:i') . '. Jatah siang mulai pukul '
                                . $bolehSiang->format('H:i') . '.',
                            'data' => null,
                            'reason' => self::ERROR_TERLALU_CEPAT,
                        ];
                    }

                    // Second scan = siang
                    $ticket->update([
                        'konsumsi_siang_at' => now(),
                        'konsumsi_siang_by' => $scanner?->id,
                    ]);

                    Log::info('Konsumsi siang recorded', [
                        'ticket_id' => $ticketId,
                        'mahasiswa_id' => $ticket->mahasiswa_id,
                        'scanner_id' => $scanner?->id,
                    ]);

                    return [
                        'success' => true,
                        'message' => '✓ ' . ($ticket->mahasiswa->nama ?? 'Mahasiswa') . ' - Konsumsi Siang',
                        'data' => [
                            'ticket_id' => $ticketId,
                            'mahasiswa_id' => $ticket->mahasiswa_id,
                            'mahasiswa_nama' => $ticket->mahasiswa->nama,
                            'mahasiswa_npm' => $ticket->mahasiswa->npm,
                            'scanned_at' => now()->format('Y-m-d H:i:s'),
                            'scanned_by' => $scanner?->name,
                            'type' => 'siang',
                        ],
                        'reason' => 'success',
                    ];
                } else {
                    // Already did both scans
                    return [
                        'success' => false,
                        'message' => $this->getErrorMessage(self::ERROR_CODES['konsumsi_all_done']),
                        'data' => null,
                        'reason' => self::ERROR_CODES['konsumsi_all_done'],
                    ];
                }
            });
        } catch (QueryException $e) {
            Log::error('Database error recording konsumsi', [
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
            ]);

            return [
                'success' => false,
                'message' => $this->getErrorMessage(self::ERROR_CODES['database']),
                'data' => null,
                'reason' => self::ERROR_CODES['database'],
            ];
        } catch (\Throwable $e) {
            Log::error('Error recording konsumsi', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan sistem. Silakan coba lagi.',
                'data' => null,
                'reason' => 'ERROR_SYSTEM',
            ];
        }
    }

    /**
     * Mode satu jatah: konsumsi dicatat sebagai konsumsi siang. Dipanggil di dalam transaksi
     * dengan tiket yang sudah dikunci.
     */
    private function catatSatuJatah(GraduationTicket $ticket, ?User $scanner): array
    {
        $nama = $ticket->mahasiswa->nama ?? 'Wisudawan';

        if ($ticket->konsumsi_siang_at) {
            return [
                'success' => false,
                'message' => $nama . ' sudah mengambil konsumsi pukul ' . $ticket->konsumsi_siang_at->format('H:i') . '.',
                'data' => null,
                'reason' => self::ERROR_CODES['konsumsi_all_done'],
            ];
        }

        $ticket->update([
            'konsumsi_siang_at' => now(),
            'konsumsi_siang_by' => $scanner?->id,
        ]);

        Log::info('Konsumsi recorded (satu jatah)', [
            'ticket_id' => $ticket->id,
            'mahasiswa_id' => $ticket->mahasiswa_id,
            'scanner_id' => $scanner?->id,
        ]);

        return [
            'success' => true,
            'message' => '✓ ' . $nama . ' - Konsumsi',
            'data' => [
                'ticket_id' => $ticket->id,
                'mahasiswa_id' => $ticket->mahasiswa_id,
                'mahasiswa_nama' => $ticket->mahasiswa->nama,
                'mahasiswa_npm' => $ticket->mahasiswa->npm,
                'scanned_at' => now()->format('Y-m-d H:i:s'),
                'scanned_by' => $scanner?->name,
                'type' => 'siang',
            ],
            'reason' => 'success',
        ];
    }

    /**
     * Validate QR code for konsumsi
     *
     * @param string $qrData Encrypted QR code data
     * @return array Validation result with keys: valid, ticket_id, ticket, reason
     */
    public function validateQRCode(string $qrData): array
    {
        // Step 1: Format validation
        if (empty($qrData)) {
            return [
                'valid' => false,
                'ticket_id' => null,
                'ticket' => null,
                'reason' => self::ERROR_CODES['empty_qr'],
            ];
        }

        if (strlen($qrData) > 10000) {
            return [
                'valid' => false,
                'ticket_id' => null,
                'ticket' => null,
                'reason' => self::ERROR_CODES['qr_too_long'],
            ];
        }

        // Step 2: Decryption
        try {
            $decrypted = $this->qrCodeService->decryptQRData($qrData);
        } catch (\Exception $e) {
            Log::warning('QR decryption exception', ['error' => $e->getMessage()]);

            return [
                'valid' => false,
                'ticket_id' => null,
                'ticket' => null,
                'reason' => self::ERROR_CODES['decryption_exception'],
            ];
        }

        if ($decrypted === null) {
            return [
                'valid' => false,
                'ticket_id' => null,
                'ticket' => null,
                'reason' => self::ERROR_CODES['decryption_failed'],
            ];
        }

        // Step 3: Structure validation
        if (!isset($decrypted['ticket_id']) || !isset($decrypted['event_id']) || !isset($decrypted['role'])) {
            return [
                'valid' => false,
                'ticket_id' => null,
                'ticket' => null,
                'reason' => self::ERROR_CODES['missing_fields'],
            ];
        }

        $ticketId = $decrypted['ticket_id'];
        $eventId = $decrypted['event_id'];
        $role = $decrypted['role'];

        if ($role !== 'mahasiswa') {
            return [
                'valid' => false,
                'ticket_id' => $ticketId,
                'ticket' => null,
                'reason' => self::ERROR_CODES['invalid_role'],
            ];
        }

        // Step 4: Database lookup
        $ticket = GraduationTicket::find($ticketId);

        if (!$ticket) {
            return [
                'valid' => false,
                'ticket_id' => $ticketId,
                'ticket' => null,
                'reason' => self::ERROR_CODES['ticket_not_found'],
            ];
        }

        // Step 5: Verify event exists and is active
        if ((int) $ticket->graduation_event_id !== (int) $eventId) {
            return [
                'valid' => false,
                'ticket_id' => $ticketId,
                'ticket' => $ticket,
                'reason' => self::ERROR_CODES['invalid_event'],
            ];
        }

        if (!$ticket->graduationEvent || !$ticket->graduationEvent->is_active) {
            return [
                'valid' => false,
                'ticket_id' => $ticketId,
                'ticket' => $ticket,
                'reason' => self::ERROR_CODES['event_not_active'],
            ];
        }

        // Step 6: Check ticket expiration
        if ($ticket->isExpired()) {
            return [
                'valid' => false,
                'ticket_id' => $ticketId,
                'ticket' => $ticket,
                'reason' => self::ERROR_CODES['ticket_expired'],
            ];
        }

        // Step 7: Check if both konsumsi scans are done
        if (!is_null($ticket->konsumsi_pagi_at) && !is_null($ticket->konsumsi_siang_at)) {
            return [
                'valid' => false,
                'ticket_id' => $ticketId,
                'ticket' => $ticket,
                'reason' => self::ERROR_CODES['konsumsi_all_done'],
            ];
        }

        return [
            'valid' => true,
            'ticket_id' => $ticketId,
            'ticket' => $ticket,
            'reason' => 'valid',
        ];
    }

    /**
     * Get error message in Indonesian based on error code
     *
     * @param string $errorCode Error code
     * @return string Error message
     */
    private function getErrorMessage(string $errorCode): string
    {
        $messages = [
            'ERROR_EMPTY_QR' => 'QR Code kosong atau tidak valid',
            'ERROR_QR_TOO_LONG' => 'QR Code terlalu panjang',
            'ERROR_DECRYPTION_EXCEPTION' => 'Gagal menguraikan QR Code',
            'ERROR_DECRYPTION_FAILED' => 'QR Code tidak dapat diuraikan',
            'ERROR_MISSING_FIELDS' => 'QR Code tidak lengkap',
            'ERROR_INVALID_ROLE' => 'QR Code konsumsi harus milik mahasiswa',
            'ERROR_TICKET_NOT_FOUND' => 'Tiket tidak ditemukan',
            'ERROR_TICKET_EXPIRED' => 'Tiket sudah kadaluarsa',
            'ERROR_KONSUMSI_PAGI_DUPLICATE' => 'Mahasiswa ini sudah scan konsumsi pagi',
            'ERROR_KONSUMSI_SIANG_DUPLICATE' => 'Mahasiswa ini sudah scan konsumsi siang',
            'ERROR_KONSUMSI_ALL_DONE' => 'Konsumsi pagi & siang sudah selesai',
            'ERROR_DATABASE' => 'Kesalahan database',
            'ERROR_EVENT_NOT_ACTIVE' => 'Event wisuda tidak aktif',
            'ERROR_INVALID_EVENT' => 'Event tidak sesuai',
            'ERROR_SYSTEM' => 'Terjadi kesalahan sistem',
        ];

        return $messages[$errorCode] ?? 'Terjadi kesalahan yang tidak diketahui';
    }

    private function isDuplicateKeyException(QueryException $e): bool
    {
        $driverCode = $e->errorInfo[1] ?? null;

        if ($driverCode === 1062) {
            return true;
        }

        return str_contains($e->getMessage(), 'UNIQUE constraint failed') ||
            str_contains($e->getMessage(), 'Duplicate entry');
    }

    /**
     * Get konsumsi statistics for an event
     *
     * @param int $eventId Graduation event ID
     * @return array Statistics
     */
    public function getKonsumsiStats(int $eventId): array
    {
        $totalTickets = GraduationTicket::where('graduation_event_id', $eventId)->count();
        $konsumsiCount = GraduationTicket::where('graduation_event_id', $eventId)
            ->where('konsumsi_diterima', true)
            ->count();

        return [
            'total' => $totalTickets,
            'received' => $konsumsiCount,
            'pending' => $totalTickets - $konsumsiCount,
            'percentage' => $totalTickets > 0 ? round(($konsumsiCount / $totalTickets) * 100, 2) : 0,
        ];
    }

    /**
     * Get konsumsi records for an event with detailed information
     *
     * @param int $eventId Graduation event ID
     * @param array $filters Optional filters
     * @return \Illuminate\Pagination\Paginator
     */
    public function getKonsumsiRecords(int $eventId, array $filters = [])
    {
        $query = GraduationTicket::where('graduation_event_id', $eventId)
            ->with(['mahasiswa', 'konsumsiRecord.scannedBy'])
            ->select([
                'graduation_tickets.id',
                'graduation_tickets.mahasiswa_id',
                'graduation_tickets.konsumsi_diterima',
                'graduation_tickets.konsumsi_at',
            ]);

        // Filter by status if provided
        if (isset($filters['status'])) {
            if ($filters['status'] === 'received') {
                $query->where('konsumsi_diterima', true);
            } elseif ($filters['status'] === 'pending') {
                $query->where('konsumsi_diterima', false);
            }
        }

        // Search by nama or npm if provided
        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->whereHas('mahasiswa', function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('npm', 'like', "%{$search}%");
            });
        }

        return $query->paginate(50);
    }
}
