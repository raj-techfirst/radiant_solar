<?php

namespace App\Http\Controllers;

use App\Models\Policy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PolicyController extends Controller
{
    private const ALL_TYPES = ['trading', 'resident', 'roof'];

    public function index()
    {
        return redirect()->route('policy.create');
    }

    public function create(Request $request)
    {
        $selectedType = in_array($request->get('type'), self::ALL_TYPES, true)
            ? $request->get('type')
            : 'trading';

        return $this->renderPolicyForm($selectedType);
    }

    public function store(Request $request)
    {
        if ($request->input('form_type') === 'trading') {
            return $this->storeTradingPolicy($request);
        }

        $validator = Validator::make($request->all(), [
            'form_type' => 'required|in:resident,roof',
            'validity_days' => 'required|integer|min:1|max:365',
            'warranty_cards' => 'required|array|min:1',
            'warranty_cards.*.big' => 'required|string|max:50',
            'warranty_cards.*.title' => 'required|string|max:120',
            'warranty_cards.*.desc' => 'required|string|max:500',
            'warranty_exclusions' => 'required|array|min:1',
            'warranty_exclusions.*' => 'required|string|max:500',
            'payment_terms' => 'required|array|size:2',
            'payment_terms.*.percentage' => 'required|string|max:30',
            'payment_terms.*.label' => 'required|string|max:150',
            'delivery_terms' => 'required|array|min:1',
            'delivery_terms.*' => 'required|string|max:500',
        ], [
            'form_type.required' => 'Select proposal type',
            'form_type.in' => 'Invalid proposal type',
            'validity_days.required' => 'Enter offer validity days',
            'warranty_cards.required' => 'Add at least one warranty box',
            'warranty_cards.*.big.required' => 'Enter warranty duration',
            'warranty_cards.*.title.required' => 'Enter warranty title',
            'warranty_cards.*.desc.required' => 'Enter warranty description',
            'warranty_exclusions.required' => 'Add at least one warranty exclusion',
            'warranty_exclusions.*.required' => 'Enter warranty exclusion text',
            'payment_terms.required' => 'Enter payment terms',
            'payment_terms.*.percentage.required' => 'Enter payment percentage',
            'payment_terms.*.label.required' => 'Enter payment term description',
            'delivery_terms.required' => 'Add at least one delivery, insurance & validity point',
            'delivery_terms.*.required' => 'Enter delivery, insurance & validity text',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Please input proper data.',
                'errors' => $validator->errors(),
            ]);
        }

        DB::beginTransaction();
        try {
            $formType = $request->input('form_type');
            $termsData = [
                'validity_days' => (int) $request->input('validity_days'),
                'warranty_cards' => collect($request->input('warranty_cards', []))
                    ->map(fn ($card) => [
                        'big' => trim((string) ($card['big'] ?? '')),
                        'title' => trim((string) ($card['title'] ?? '')),
                        'desc' => trim((string) ($card['desc'] ?? '')),
                    ])
                    ->values()
                    ->all(),
                'warranty_exclusions' => collect($request->input('warranty_exclusions', []))
                    ->map(fn ($line) => trim((string) $line))
                    ->values()
                    ->all(),
                'payment_terms' => collect($request->input('payment_terms', []))
                    ->map(fn ($term) => [
                        'percentage' => trim((string) ($term['percentage'] ?? '')),
                        'label' => trim((string) ($term['label'] ?? '')),
                    ])
                    ->values()
                    ->all(),
                'delivery_terms' => collect($request->input('delivery_terms', []))
                    ->map(fn ($line) => trim((string) $line))
                    ->values()
                    ->all(),
            ];

            $policy = Policy::updateOrCreate(
                ['form_type' => $formType],
                ['terms_data' => $termsData]
            );

            DB::commit();

            return response()->json([
                'data' => route('policy.create', ['type' => $formType]),
                'status' => true,
                'policy_id' => $policy->id,
                'message' => 'Warranty & Terms saved successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'server_error' => 'Something went wrong. Please try again.',
            ]);
        }
    }

    public function show(Request $request)
    {
        $formType = in_array($request->form_type, self::ALL_TYPES, true)
            ? $request->form_type
            : 'trading';

        if ($formType === 'trading') {
            $policy = Policy::select('id', 'form_type', 'policy')->where('form_type', 'trading')->first();

            return response()->json([
                'status' => true,
                'form_type' => 'trading',
                'policy' => $policy ?? ['form_type' => 'trading', 'policy' => ''],
            ]);
        }

        $policy = Policy::where('form_type', $formType)->first();

        return response()->json([
            'status' => true,
            'form_type' => $formType,
            'policy_id' => $policy?->id,
            'terms_data' => Policy::resolvedTermsData($policy, $formType),
            'defaults' => Policy::defaultTermsData($formType),
        ]);
    }

    public function edit($id)
    {
        $policy = Policy::findOrFail($id);
        $selectedType = in_array($policy->form_type, self::ALL_TYPES, true)
            ? $policy->form_type
            : 'trading';

        return $this->renderPolicyForm($selectedType);
    }

    public function update(Request $request, Policy $policy)
    {
        //
    }

    public function destroy(Policy $policy)
    {
        //
    }

    private function storeTradingPolicy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'policy' => 'required',
        ], [
            'policy.required' => 'Enter Policy',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Please input proper data.',
                'errors' => $validator->errors(),
            ]);
        }

        DB::beginTransaction();
        try {
            $policy = Policy::updateOrCreate(
                ['form_type' => 'trading'],
                ['policy' => $request->input('policy')]
            );

            DB::commit();

            return response()->json([
                'data' => route('policy.create', ['type' => 'trading']),
                'status' => true,
                'policy_id' => $policy->id,
                'message' => 'Policy updated successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'server_error' => 'Something went wrong. Please try again.',
            ]);
        }
    }

    private function renderPolicyForm(string $selectedType)
    {
        $structuredType = in_array($selectedType, Policy::PROPOSAL_TYPES, true) ? $selectedType : 'resident';
        $policy = Policy::where('form_type', $selectedType)->first();
        $tradingPolicy = $selectedType === 'trading'
            ? $policy
            : Policy::where('form_type', 'trading')->first();
        $structuredPolicy = $selectedType === $structuredType
            ? $policy
            : Policy::where('form_type', $structuredType)->first();

        $termsData = Policy::resolvedTermsData($structuredPolicy, $structuredType);
        $defaultTermsData = Policy::defaultTermsData($structuredType);
        $tradingPolicyHtml = $tradingPolicy?->policy ?? '';

        return view('admin.policy.index', compact(
            'policy',
            'selectedType',
            'termsData',
            'defaultTermsData',
            'tradingPolicyHtml'
        ));
    }
}
