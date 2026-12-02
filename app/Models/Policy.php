<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Policy extends Model
{
    use HasFactory, SoftDeletes;

    public const PROPOSAL_TYPES = ['resident', 'roof'];

    protected $table = 'policies';
    protected $primarykey = 'id';
    protected $guarded = ['id'];

    protected $casts = [
        'terms_data' => 'array',
    ];

    /**
     * Default structured Warranty & Terms data matching the proposal PDF templates.
     */
    public static function defaultTermsData(string $formType): array
    {
        $warrantyCards = $formType === 'roof'
            ? [
                [
                    'big' => '1 yr',
                    'title' => 'Balance of system',
                    'desc' => 'Warranty on the balance of the system.',
                ],
                [
                    'big' => '1 yr',
                    'title' => 'Workmanship',
                    'desc' => 'Installation workmanship warranty.',
                ],
            ]
            : [
                [
                    'big' => '5 yrs',
                    'title' => 'Other equipment',
                    'desc' => 'From the date of installation of the project.',
                ],
            ];

        return [
            'validity_days' => 7,
            'warranty_cards' => $warrantyCards,
            'warranty_exclusions' => [
                'Breakage of panels or any other equipment is not covered under warranty.',
                'Products damaged, misused, abnormally handled, or not maintained as per the product manual.',
                'Unauthorised tampering with electrical parts and connections.',
                'Abnormal environmental conditions such as acid rain, earthquake, heavy wind, rains, etc.',
            ],
            'payment_terms' => [
                ['percentage' => '10%', 'label' => 'Advance with purchase order'],
                ['percentage' => '90%', 'label' => 'Before material dispatch'],
            ],
            'delivery_terms' => [
                'Delivery: normally 90 days from the date of PO, subject to all legal procedures and sanctions from concerned Govt. departments.',
                'Insurance: after commissioning the plant is handed over to the client, who arranges suitable asset insurance for the PV system.',
                'Validity: this offer remains open for acceptance for 7 days from the date of the offer.',
            ],
        ];
    }

    /**
     * Resolve saved structured terms merged with PDF defaults.
     */
    public static function resolvedTermsData(?self $policy, string $formType): array
    {
        $defaults = self::defaultTermsData($formType);
        $stored = is_array($policy?->terms_data) ? $policy->terms_data : [];

        $validityDays = (int) ($stored['validity_days'] ?? $defaults['validity_days']);
        if ($validityDays <= 0) {
            $validityDays = $defaults['validity_days'];
        }

        $warrantyCards = collect($stored['warranty_cards'] ?? [])
            ->filter(fn ($card) => is_array($card) && trim((string) ($card['big'] ?? '')) !== '' && trim((string) ($card['title'] ?? '')) !== '')
            ->map(fn ($card) => [
                'big' => trim((string) $card['big']),
                'title' => trim((string) $card['title']),
                'desc' => trim((string) ($card['desc'] ?? '')),
            ])
            ->values()
            ->all();

        $exclusions = collect($stored['warranty_exclusions'] ?? [])
            ->map(fn ($line) => trim((string) $line))
            ->filter(fn ($line) => $line !== '')
            ->values()
            ->all();

        $paymentTerms = [];
        foreach ([0, 1] as $idx) {
            $term = $stored['payment_terms'][$idx] ?? [];
            $defaultTerm = $defaults['payment_terms'][$idx];
            $pct = trim((string) ($term['percentage'] ?? ''));
            $lbl = trim((string) ($term['label'] ?? ''));
            $paymentTerms[] = [
                'percentage' => $pct !== '' ? $pct : $defaultTerm['percentage'],
                'label' => $lbl !== '' ? $lbl : $defaultTerm['label'],
            ];
        }

        $deliveryTerms = collect($stored['delivery_terms'] ?? [])
            ->map(fn ($line) => trim((string) $line))
            ->filter(fn ($line) => $line !== '')
            ->values()
            ->all();

        return [
            'validity_days' => $validityDays,
            'warranty_cards' => ! empty($warrantyCards) ? $warrantyCards : $defaults['warranty_cards'],
            'warranty_exclusions' => ! empty($exclusions) ? $exclusions : $defaults['warranty_exclusions'],
            'payment_terms' => $paymentTerms,
            'delivery_terms' => ! empty($deliveryTerms) ? $deliveryTerms : $defaults['delivery_terms'],
        ];
    }
}
