<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Professional extends Model
{
    protected $fillable = [
        'full_name', 'first_name', 'last_name', 'username', 'email', 'phone', 'password', 'profile_photo', 'cover_photo',
        'date_of_birth', 'gender', 'city', 'state', 'country',
        'languages', 'category', 'rating', 'custom_reviews_count', 'skills', 'featured_skills', 'expertises', 'services', 'education', 'show_education_on_cv', 'experience_records', 'experience_years', 'referees',
        'about', 'experience_summary', 'my_update', 'lets_connect', 'highlight_quote', 'hourly_rate', 'half_day_rate', 'full_day_rate',
        'one_day_rate', 'two_day_rate', 'rehearsal_rate', 'working_hours', 'rehearsal_option', 'has_multi_day_discount', 'multi_day_discount_pct', 'multi_day_min_days', 'multi_day_discount', 'rate_type', 'currency',
        'booking_policy', 'availability_dates', 'blocked_dates', 'assignment_types', 'gallery_photos',
        'availability', 'preferred_locations', 'other_cities', 'social_links', 'resume',
        'government_id', 'status', 'is_public', 'submitted_for_review_at', 'interview_date', 'interview_time', 'interview_link', 'interviewer_name', 'interview_notes', 'interview_status', 'payment_details',
        'uniform', 'journey_blogs',
        'email_verified_at', 'verification_token', 'is_onboarded',
        'wallet_pending', 'wallet_balance', 'wallet_withdrawn',
        'google_id', 'facebook_id', 'linkedin_id', 'auth_provider', 'api_token'
    ];

    protected $hidden = ['password', 'api_token'];

    protected $attributes = [
        'currency' => 'KES',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'submitted_for_review_at' => 'datetime',
        'interview_date' => 'date',
        'is_onboarded' => 'boolean',
        'show_education_on_cv' => 'boolean',
        'has_multi_day_discount' => 'boolean',
        'is_public' => 'boolean',
        'languages' => 'array',
        'preferred_locations' => 'array',
        'other_cities' => 'array',
        'social_links' => 'array',
        'gallery_photos' => 'array',
        'services' => 'array',
        'education' => 'array',
        'experience_records' => 'array',
        'referees' => 'array',
        'featured_skills' => 'array',
        'expertises' => 'array',
        'availability_dates' => 'array',
        'blocked_dates' => 'array',
        'assignment_types' => 'array',
        'payment_details' => 'array',
        'uniform' => 'array',
        'journey_blogs' => 'array',
        'wallet_pending' => 'decimal:2',
        'wallet_balance' => 'decimal:2',
        'wallet_withdrawn' => 'decimal:2',
        'multi_day_discount_pct' => 'decimal:2',
    ];

    public function suggestedSkills(): HasMany
    {
        return $this->hasMany(SuggestedSkill::class);
    }

    public function getPipelineStatusAttribute(): string
    {
        if (is_null($this->email_verified_at)) {
            return 'Email Verification Pending';
        }
        if ($this->status === 'approved') {
            return 'Approved';
        }
        if ($this->status === 'rejected') {
            return 'Application Declined';
        }
        if ($this->status === 'suspended') {
            return 'Account Suspended';
        }
        if ($this->interview_status === 'scheduled') {
            return 'Interview Scheduled';
        }
        if (!empty($this->interview_notes)) {
            return 'More Information Required';
        }
        if (!is_null($this->submitted_for_review_at)) {
            return 'Under Review';
        }
        return 'Profile in Progress';
    }

    public static function socialPlatforms(): array
    {
        return [
            'instagram' => [
                'label' => 'Instagram Handle / URL',
                'display_prefix' => 'instagram.com/',
                'save_prefix' => 'https://www.instagram.com/',
                'placeholder' => 'janedoe',
                'weight' => 2,
                'strip_patterns' => [
                    '#^https?://(www\.)?instagram\.com/#i',
                    '#^(www\.)?instagram\.com/#i',
                ],
                'trim_at' => true,
            ],
            'linkedin' => [
                'label' => 'LinkedIn Profile URL',
                'display_prefix' => 'linkedin.com/in/',
                'save_prefix' => 'https://www.linkedin.com/in/',
                'placeholder' => 'janedoe',
                'weight' => 2,
                'strip_patterns' => [
                    '#^https?://([a-z]{2,3}\.)?(www\.)?linkedin\.com/in/#i',
                    '#^(www\.)?linkedin\.com/in/#i',
                    '#^https?://([a-z]{2,3}\.)?(www\.)?linkedin\.com/#i',
                ],
                'trim_at' => false,
            ],
            'facebook' => [
                'label' => 'Facebook Profile URL',
                'display_prefix' => 'facebook.com/',
                'save_prefix' => 'https://www.facebook.com/',
                'placeholder' => 'janedoe',
                'weight' => 2,
                'strip_patterns' => [
                    '#^https?://(www\.|m\.)?facebook\.com/#i',
                    '#^(www\.|m\.)?facebook\.com/#i',
                    '#^https?://(www\.)?fb\.com/#i',
                ],
                'trim_at' => false,
            ],
            'tiktok' => [
                'label' => 'TikTok Handle',
                'display_prefix' => 'tiktok.com/@',
                'save_prefix' => 'https://www.tiktok.com/@',
                'placeholder' => 'janedoe_events',
                'weight' => 2,
                'strip_patterns' => [
                    '#^https?://(www\.)?tiktok\.com/@?#i',
                    '#^(www\.)?tiktok\.com/@?#i',
                ],
                'trim_at' => true,
            ],
            'x' => [
                'label' => 'X (Twitter) Handle',
                'display_prefix' => 'x.com/',
                'save_prefix' => 'https://x.com/',
                'placeholder' => 'janedoe_x',
                'weight' => 2,
                'strip_patterns' => [
                    '#^https?://(www\.)?(x|twitter)\.com/#i',
                    '#^(www\.)?(x|twitter)\.com/#i',
                ],
                'trim_at' => true,
            ],
            'website' => [
                'label' => 'Portfolio / Online Resume URL',
                'display_prefix' => 'https://',
                'save_prefix' => 'https://',
                'placeholder' => 'janedoe.com',
                'weight' => 2,
                'strip_patterns' => [
                    '#^https?://#i',
                ],
                'trim_at' => false,
            ],
        ];
    }

    public static function extractSocialHandle(string $platform, ?string $rawValue): string
    {
        $value = trim((string) $rawValue);
        if ($value === '') {
            return '';
        }

        $platforms = self::socialPlatforms();
        $config = $platforms[$platform] ?? null;
        if ($config) {
            foreach ($config['strip_patterns'] as $pattern) {
                $value = preg_replace($pattern, '', $value);
            }
            if (!empty($config['trim_at'])) {
                $value = ltrim($value, '@');
            }
        }

        $value = trim($value, " \t\n\r\0\x0B/");

        return $value;
    }

    public static function formatSocialUrl(string $platform, ?string $rawValue): ?string
    {
        $handle = self::extractSocialHandle($platform, $rawValue);
        if ($handle === '') {
            return null;
        }

        $platforms = self::socialPlatforms();
        $prefix = $platforms[$platform]['save_prefix'] ?? '';

        return $prefix . $handle;
    }

    private function hasNonEmptyRecords($value): bool
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($value) || empty($value)) {
            return false;
        }
        foreach ($value as $item) {
            if (is_array($item)) {
                $nonEmpty = array_filter($item, fn($v) => !is_null($v) && trim((string) (is_array($v) ? implode('', $v) : $v)) !== '');
                if (!empty($nonEmpty)) {
                    return true;
                }
            } elseif (trim((string) $item) !== '') {
                return true;
            }
        }

        return false;
    }

    public function getCompletionBreakdownAttribute(): array
    {
        $socials = is_array($this->social_links)
            ? $this->social_links
            : (json_decode($this->social_links ?? '[]', true) ?: []);

        $skillsList = is_array($this->featured_skills) ? array_filter($this->featured_skills) : [];
        $expertisesList = $this->hasNonEmptyRecords($this->expertises);
        $hasSkills = !empty(trim((string) $this->skills)) || !empty($skillsList) || $expertisesList;

        $hasExperience = $this->hasNonEmptyRecords($this->experience_records);
        $hasEducation = $this->hasNonEmptyRecords($this->education);
        $hasReferees = $this->hasNonEmptyRecords($this->referees);

        $langs = is_array($this->languages) ? array_filter($this->languages) : [];
        $hasAvailabilityDetails = $this->hasNonEmptyRecords($this->availability_dates)
            || $this->hasNonEmptyRecords($this->other_cities)
            || $this->hasNonEmptyRecords($this->preferred_locations)
            || $this->hasNonEmptyRecords($this->assignment_types);

        $hasBaseRate = ((float) $this->full_day_rate > 0)
            || ((float) $this->one_day_rate > 0)
            || ((float) $this->hourly_rate > 0)
            || ((float) $this->half_day_rate > 0);
        $hasRateExtras = $hasBaseRate && (
            ((float) $this->two_day_rate > 0)
            || ((float) $this->rehearsal_rate > 0)
            || !empty(trim((string) $this->rehearsal_option))
            || (bool) $this->has_multi_day_discount
        );

        $uniformData = is_array($this->uniform) ? $this->uniform : (json_decode($this->uniform ?? '[]', true) ?: []);
        $hasUniform = $this->hasNonEmptyRecords($uniformData);
        $hasBlogs = $this->hasNonEmptyRecords($this->journey_blogs);

        $weights = [
            // Personal Information (15%)
            'full_name' => [!empty(trim((string) $this->full_name)), 3],
            'email' => [!empty(trim((string) $this->email)), 3],
            'phone' => [!empty(trim((string) $this->phone)), 3],
            'category' => [!empty(trim((string) $this->category)), 2],
            'gender' => [!empty(trim((string) $this->gender)), 2],
            'date_of_birth' => [!empty($this->date_of_birth), 2],

            // Profile Media (15%)
            'profile_photo' => [!empty(trim((string) $this->profile_photo)), 8],
            'gallery_photos' => [$this->hasNonEmptyRecords($this->gallery_photos), 5],
            'cover_photo' => [!empty(trim((string) $this->cover_photo)), 2],

            // About You (12%)
            'about' => [strlen(trim((string) $this->about)) >= 15, 8],
            'my_update' => [!empty(trim((string) $this->my_update)), 2],
            'lets_connect' => [!empty(trim((string) $this->lets_connect)), 2],

            // Social Media & Portfolio Links (12%)
            'social_instagram' => [self::extractSocialHandle('instagram', $socials['instagram'] ?? '') !== '', 2],
            'social_linkedin' => [self::extractSocialHandle('linkedin', $socials['linkedin'] ?? '') !== '', 2],
            'social_facebook' => [self::extractSocialHandle('facebook', $socials['facebook'] ?? '') !== '', 2],
            'social_tiktok' => [self::extractSocialHandle('tiktok', $socials['tiktok'] ?? '') !== '', 2],
            'social_x' => [self::extractSocialHandle('x', $socials['x'] ?? ($socials['twitter'] ?? '')) !== '', 2],
            'social_website' => [self::extractSocialHandle('website', $socials['website'] ?? '') !== '', 2],

            // Qualifications & Experience (22%)
            'skills' => [$hasSkills, 6],
            'experience_records' => [$hasExperience, 6],
            'education' => [$hasEducation, 5],
            'referees' => [$hasReferees, 5],

            // Locations & Availability (10%)
            'country' => [!empty(trim((string) $this->country)), 3],
            'city' => [!empty(trim((string) $this->city)), 3],
            'languages' => [!empty($langs), 2],
            'availability_details' => [$hasAvailabilityDetails, 2],

            // Service Rates (10%)
            'base_rate' => [$hasBaseRate, 6],
            'working_hours' => [$hasBaseRate && (int) $this->working_hours > 0, 2],
            'rate_extras' => [$hasRateExtras, 2],

            // Attire & Career Journey (4%)
            'uniform' => [$hasUniform, 2],
            'journey_blogs' => [$hasBlogs, 2],
        ];

        $earned = 0;
        $total = 0;
        foreach ($weights as [$completed, $weight]) {
            $total += $weight;
            if ($completed) {
                $earned += $weight;
            }
        }

        $percentage = $total > 0 ? (int) round(($earned / $total) * 100) : 0;

        return [
            'earned' => $earned,
            'total' => $total,
            'percentage' => min(100, max(0, $percentage)),
            'weights' => $weights,
        ];
    }

    public function getCompletionPercentageAttribute(): int
    {
        return $this->completion_breakdown['percentage'];
    }

    public function getNextIncompleteRequirementAttribute(): string
    {
        $w = $this->completion_breakdown['weights'];

        if (!$w['full_name'][0] || !$w['email'][0] || !$w['phone'][0]) {
            return 'Personal Information (Name, Email, Phone)';
        }
        if (!$w['profile_photo'][0]) {
            return 'Profile Photo';
        }
        if (!$w['about'][0]) {
            return 'About You (Work Bio & Description)';
        }
        if (!$w['skills'][0] || !$w['experience_records'][0]) {
            return 'Experience & Qualifications (Skills or Work History)';
        }
        if (!$w['country'][0] || !$w['city'][0]) {
            return 'Working Locations & Cities';
        }
        if (!$w['base_rate'][0]) {
            return 'Service Rates & Daily Fee';
        }
        if (!$w['gallery_photos'][0]) {
            return 'Portfolio Photos';
        }
        if (!$w['social_instagram'][0] && !$w['social_linkedin'][0] && !$w['social_facebook'][0] && !$w['social_tiktok'][0] && !$w['social_x'][0] && !$w['social_website'][0]) {
            return 'Social Media & Portfolio Links';
        }

        return $this->completion_percentage >= 100 ? 'Profile 100% Complete!' : 'Complete Remaining Profile Details';
    }

    public function getRouteKeyName()
    {
        return 'username';
    }

    public function getRouteKey()
    {
        return !empty($this->username) ? $this->username : $this->id;
    }

    public function resolveRouteBinding($value, $field = null)
    {
        return $this->where('username', $value)
            ->orWhere('id', $value)
            ->orWhere('full_name', $value)
            ->first();
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(StaffingAssignment::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function visibleReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_visible', true);
    }

    public function withdrawalRequests(): HasMany
    {
        return $this->hasMany(WithdrawalRequest::class);
    }

    public function getAverageRatingAttribute(): float
    {
        $visibleCount = $this->visibleReviews()->count();
        if ($visibleCount > 0) {
            $avg = $this->visibleReviews()->avg('rating');
            return $avg !== null ? (float) round($avg, 1) : 0.0;
        }

        if ($this->reviews()->count() > 0) {
            $avg = $this->reviews()->avg('rating');
            return $avg !== null ? (float) round($avg, 1) : 0.0;
        }

        return 0.0;
    }

    public function getReviewsCountAttribute(): int
    {
        $visibleCount = $this->visibleReviews()->count();
        if ($visibleCount > 0) {
            return $visibleCount;
        }

        return $this->reviews()->count();
    }

    public function getCompletedGigsCountAttribute(): int
    {
        $assignmentsCount = $this->assignments()->count();
        if ($assignmentsCount > 0) {
            return $assignmentsCount;
        }
        return $this->reviews()->count();
    }

    public function getOnTimeRateAttribute(): string
    {
        $totalAssignments = $this->assignments()->count();
        if ($totalAssignments > 0) {
            $onTime = $this->assignments()->whereIn('status', ['completed', 'assigned', 'accepted'])->count();
            return round(($onTime / $totalAssignments) * 100) . '%';
        }
        return '100%';
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'client_favorites', 'professional_id', 'user_id')->withTimestamps();
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        return get_storage_url($this->profile_photo);
    }

    public function getCoverPhotoUrlAttribute(): ?string
    {
        return get_storage_url($this->cover_photo);
    }

    public function getVerifiedRefereesAttribute(): array
    {
        if (!is_array($this->referees)) {
            return [];
        }

        return array_values(array_filter($this->referees, function ($ref) {
            $item = is_string($ref) ? json_decode($ref, true) : $ref;
            if (!is_array($item)) return false;
            $status = strtolower($item['status'] ?? '');
            return ($status === 'verified' || !empty($item['is_confirmed']));
        }));
    }
}
