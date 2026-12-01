<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Stored values are kept <= 20 characters (the `status` column is varchar(20)),
 * which is why the longer applicant-facing names ("Internship Confirmed", ...) are
 * labels rather than values. Existing rows keep working: no stored value changed.
 */
enum InternshipApplicationStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case UnderReview = 'under_review';
    case Shortlisted = 'shortlisted';
    case InterviewScheduled = 'interview_scheduled';
    case Selected = 'selected';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Application Submitted',
            self::UnderReview => 'Under Review',
            self::Shortlisted => 'Shortlisted',
            self::InterviewScheduled => 'Interview Scheduled',
            self::Selected => 'Selected',
            self::Confirmed => 'Internship Confirmed',
            self::InProgress => 'Internship In Progress',
            self::Completed => 'Internship Completed',
            self::Rejected => 'Rejected',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::UnderReview => 'info',
            self::Shortlisted => 'warning',
            self::InterviewScheduled => 'warning',
            self::Selected => 'success',
            self::Confirmed => 'success',
            self::InProgress => 'primary',
            self::Completed => 'primary',
            self::Rejected => 'danger',
        };
    }

    /**
     * The progress timeline, in order. Rejected is not a step: it ends the journey
     * wherever the application had got to, so it is drawn separately.
     *
     * @return array<int, self>
     */
    public static function timeline(): array
    {
        return [
            self::Pending,
            self::UnderReview,
            self::Shortlisted,
            self::InterviewScheduled,
            self::Selected,
            self::Confirmed,
            self::InProgress,
            self::Completed,
        ];
    }

    /**
     * Position of this status on the timeline (0-based), or null for Rejected.
     */
    public function timelineIndex(): ?int
    {
        $index = array_search($this, self::timeline(), true);

        return $index === false ? null : $index;
    }

    /**
     * A short, applicant-facing "what happens next" message -- deliberately
     * generic, never anything from the admin-only `notes`.
     */
    public function nextStepMessage(): string
    {
        return match ($this) {
            self::Pending => 'Your application has been received and is waiting to be reviewed.',
            self::UnderReview => 'Our team is currently reviewing your application.',
            self::Shortlisted => 'You\'ve been shortlisted. We\'ll be in touch with next steps.',
            self::InterviewScheduled => 'Your interview has been scheduled. Please see the details below.',
            self::Selected => 'Congratulations -- you\'ve been selected! We\'ll contact you with onboarding details.',
            self::Confirmed => 'Your internship is confirmed. We look forward to having you on board.',
            self::InProgress => 'Your internship is in progress. Thank you for your contribution!',
            self::Completed => 'This internship has been completed. Thank you for your contribution!',
            self::Rejected => 'We won\'t be moving forward with this application at this time. Thank you for your interest.',
        };
    }
}
