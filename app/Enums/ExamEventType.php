<?php

namespace App\Enums;

enum ExamEventType: string
{
    case ParticipantLoginSuccess = 'participant_login_success';
    case ParticipantLoginFailed = 'participant_login_failed';
    case IdentityConfirmed = 'identity_confirmed';
    case RoomTokenIssued = 'room_token_issued';
    case RoomTokenInvalid = 'room_token_invalid';
    case RoomAssigned = 'room_assigned';
    case AttemptStarted = 'attempt_started';
    case TabSwitchWarning = 'tab_switch_warning';
    case AttemptLocked = 'attempt_locked';
    case AttemptUnlocked = 'attempt_unlocked';
    case AttemptSubmitted = 'attempt_submitted';
    case AttemptTimedOut = 'attempt_timed_out';
    case CredentialIssued = 'credential_issued';
    case CredentialReset = 'credential_reset';
    case ResultsPublished = 'results_published';
    case ResultsUnpublished = 'results_unpublished';
    case CsvImported = 'csv_imported';

    public function label(): string
    {
        return match ($this) {
            self::ParticipantLoginSuccess => 'Login Peserta Berhasil',
            self::ParticipantLoginFailed => 'Login Peserta Gagal',
            self::IdentityConfirmed => 'Konfirmasi Identitas',
            self::RoomTokenIssued => 'Token Ruang Diterbitkan',
            self::RoomTokenInvalid => 'Token Ruang Tidak Valid',
            self::RoomAssigned => 'Penempatan / Pindah Ruang',
            self::AttemptStarted => 'Mulai Pengerjaan',
            self::TabSwitchWarning => 'Peringatan Perpindahan Tab',
            self::AttemptLocked => 'Sesi Ujian Terkunci',
            self::AttemptUnlocked => 'Sesi Ujian Dibuka Admin',
            self::AttemptSubmitted => 'Ujian Dikumpulkan',
            self::AttemptTimedOut => 'Waktu Ujian Habis',
            self::CredentialIssued => 'Penerbitan Kartu Peserta',
            self::CredentialReset => 'Reset Kredensial Peserta',
            self::ResultsPublished => 'Nilai Dipublikasikan',
            self::ResultsUnpublished => 'Publikasi Nilai Dibatalkan',
            self::CsvImported => 'Impor CSV',
        };
    }
}
