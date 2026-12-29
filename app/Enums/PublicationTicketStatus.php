<?php

namespace App\Enums;

enum PublicationTicketStatus: string
{
    case DraftScript = 'draft_script';
    case ReviewMedsos = 'review_medsos';
    case RevisionScript = 'revision_script';
    case DesignPdd = 'design_pdd';
    case ReviewMedfo = 'review_medfo';
    case RevisionDesign = 'revision_design';
    case ReviewKetupel = 'review_ketupel';
    case ReviewBph = 'review_bph';
    case ReadyToPublish = 'ready_to_publish';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::DraftScript => 'Draft Skrip (Humas)',
            self::ReviewMedsos => 'Review Medsos',
            self::RevisionScript => 'Revisi Skrip (Humas)',
            self::DesignPdd => 'Proses Desain (PDD)',
            self::ReviewMedfo => 'Review Medfo',
            self::RevisionDesign => 'Revisi Desain (PDD)',
            self::ReviewKetupel => 'Menunggu Pengajuan Ketupel',
            self::ReviewBph => 'Review BPH & ACC Inti',
            self::ReadyToPublish => 'Siap Dipublikasikan',
            self::Published => 'Sudah Tayang',
        };
    }

    public function stepNumber(): int
    {
        return match ($this) {
            self::DraftScript, self::RevisionScript => 1,
            self::ReviewMedsos => 2,
            self::DesignPdd, self::RevisionDesign => 3,
            self::ReviewMedfo => 4,
            self::ReviewKetupel => 5,
            self::ReviewBph => 6,
            self::ReadyToPublish, self::Published => 7,
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DraftScript => 'dash-badge-neutral',
            self::RevisionScript, self::RevisionDesign => 'dash-badge-danger',
            self::ReviewMedsos, self::ReviewMedfo, self::ReviewKetupel, self::ReviewBph => 'dash-badge-warning',
            self::DesignPdd => 'dash-badge-info',
            self::ReadyToPublish, self::Published => 'dash-badge-success',
        };
    }

    public function waitingActorLabel(): string
    {
        return match ($this) {
            self::DraftScript, self::RevisionScript => 'CO Humas Proker',
            self::ReviewMedsos => 'Kasubdiv / Tim Medsos',
            self::DesignPdd, self::RevisionDesign => 'CO PDD Proker',
            self::ReviewMedfo => 'Tim Medfo',
            self::ReviewKetupel => 'Ketua Pelaksana',
            self::ReviewBph => 'BPH Inti (Feedback BPH Umum)',
            self::ReadyToPublish => 'Siap Tayang',
            self::Published => 'Selesai',
        };
    }
}
