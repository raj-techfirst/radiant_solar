@extends('layouts.app')
@section('title', 'Terms & Conditions')
@section('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote-lite.min.css" />
@endsection
@section('content')
<div class="row">
    <div class="col-12 d-flex justify-content-between align-items-center mb-1">
        <h4 class="content-header-title mb-0">Terms &amp; Conditions</h4>
        <button type="button" class="btn btn-sm btn-outline-secondary {{ $selectedType === 'trading' ? 'd-none' : '' }}" id="resetDefaultsBtn">
            <i class="fa fa-undo me-25"></i> Reset to PDF Defaults
        </button>
    </div>

    <div class="col-12">
        <div class="card p-2">
            <form id="form" action="javascript:void(0)" method="POST">
                @csrf
                <div class="row">
                    <div class="col-12 mb-2">
                        <label class="form-label d-block fw-bold">Type <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="form-check">
                                <input name="form_type" id="radio_trading" value="trading" class="form-check-input form_type" type="radio" @checked($selectedType === 'trading')>
                                <label for="radio_trading" class="form-check-label fw-semibold">{{ __('message.Trading') }}</label>
                            </div>
                            <div class="form-check">
                                <input name="form_type" id="radio_resident" value="resident" class="form-check-input form_type" type="radio" @checked($selectedType === 'resident')>
                                <label for="radio_resident" class="form-check-label fw-semibold">{{ __('message.Resident With Subsidy') }}</label>
                            </div>
                            <div class="form-check">
                                <input name="form_type" id="radio_roof" value="roof" class="form-check-input form_type" type="radio" @checked($selectedType === 'roof')>
                                <label for="radio_roof" class="form-check-label fw-semibold">{{ __('message.Solar RoofTop') }}</label>
                            </div>
                        </div>
                    </div>

                    {{-- Trading: Classic Summernote Editor --}}
                    <div class="col-12 light-style form-group custom-input-group mt-1 {{ $selectedType === 'trading' ? '' : 'd-none' }}" id="tradingSection">
                        <textarea id="editor" name="policy">{!! $tradingPolicyHtml !!}</textarea>
                        <span class="invalid-feedback d-block" id="error_policy" role="alert"></span>
                    </div>

                    {{-- Resident With Subsidy & Solar RoofTop: Structured Warranty & Terms Form --}}
                    <div class="col-12 {{ $selectedType === 'trading' ? 'd-none' : '' }}" id="structuredTermsSection">
                        <div class="row">
                            {{-- Additional Warranty Boxes --}}
                            <div class="col-12 mb-2">
                                <div class="border rounded p-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h5 class="mb-0">Additional Warranty Boxes</h5>
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="addWarrantyCardBtn">
                                            <i class="fa fa-plus me-25"></i> Add Box
                                        </button>
                                    </div>
                                    <div id="warrantyCardsContainer"></div>
                                </div>
                            </div>

                            {{-- Warranty Exclusions --}}
                            <div class="col-12 mb-2">
                                <div class="border rounded p-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h5 class="mb-0">Warranty Exclusions</h5>
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="addExclusionBtn">
                                            <i class="fa fa-plus me-25"></i> Add Exclusion
                                        </button>
                                    </div>
                                    <div id="exclusionsContainer"></div>
                                </div>
                            </div>

                            {{-- Payment Terms --}}
                            <div class="col-12 mb-2">
                                <div class="border rounded p-1">
                                    <h5 class="mb-1">Payment Terms</h5>
                                    <div class="row">
                                        @foreach ([0, 1] as $idx)
                                            <div class="col-md-6 mb-1">
                                                <div class="border rounded p-1 bg-light">
                                                    <label class="form-label fw-bold">Payment Box {{ $idx + 1 }}</label>
                                                    <div class="row g-1">
                                                        <div class="col-4 custom-input-group">
                                                            <label class="form-label" for="payment_pct_{{ $idx }}">Percentage <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" name="payment_terms[{{ $idx }}][percentage]" id="payment_pct_{{ $idx }}" placeholder="e.g. {{ $idx === 0 ? '10%' : '90%' }}" required>
                                                        </div>
                                                        <div class="col-8 custom-input-group">
                                                            <label class="form-label" for="payment_label_{{ $idx }}">Description <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" name="payment_terms[{{ $idx }}][label]" id="payment_label_{{ $idx }}" placeholder="e.g. {{ $idx === 0 ? 'Advance with purchase order' : 'Before material dispatch' }}" required>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Delivery, Insurance & Validity --}}
                            <div class="col-12 mb-2">
                                <div class="border rounded p-1">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <h5 class="mb-0">Delivery, Insurance &amp; Validity</h5>
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="addDeliveryBtn">
                                            <i class="fa fa-plus me-25"></i> Add Point
                                        </button>
                                    </div>
                                    <div class="row mb-1">
                                        <div class="col-md-3 custom-input-group">
                                            <label class="form-label" for="validity_days">Offer Validity (Days) <span class="text-danger">*</span></label>
                                            <input type="number" min="1" max="365" class="form-control" name="validity_days" id="validity_days" placeholder="7" required>
                                            <small class="text-muted">Shown on Residential cover, journey &amp; CTA badges</small>
                                        </div>
                                    </div>
                                    <div id="deliveryContainer"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 mt-1">
                    <button type="submit" class="btn btn-sm btn-primary float-end save">{{ __('message.Submit') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('pagescript')
<script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote.min.js"></script>
<script>
    'use strict';

    let currentDefaults = @json($defaultTermsData);
    const initialTerms = @json($termsData);
    const summernoteConfig = {
        placeholder: 'Hello stand alone ui',
        tabsize: 2,
        height: 500,
        toolbar: [
            ['font', ['bold', 'underline', 'clear']],
            ['para', ['ul', 'ol']],
        ]
    };

    function escapeAttr(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function initEditor(htmlContent) {
        if ($('#editor').next('.note-editor').length) {
            $('#editor').summernote('destroy');
        }
        if (htmlContent !== undefined) {
            $('#editor').val(htmlContent);
        }
        $('#editor').summernote(summernoteConfig);
    }

    function renderWarrantyCardRow(index, card) {
        return `
            <div class="row g-1 align-items-start mb-1 warranty-card-row">
                <div class="col-md-2 custom-input-group">
                    <label class="form-label">Duration <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="warranty_cards[${index}][big]" value="${escapeAttr(card.big)}" placeholder="e.g. 5 yrs" required>
                </div>
                <div class="col-md-3 custom-input-group">
                    <label class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="warranty_cards[${index}][title]" value="${escapeAttr(card.title)}" placeholder="e.g. Other equipment" required>
                </div>
                <div class="col-md-6 custom-input-group">
                    <label class="form-label">Description <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="warranty_cards[${index}][desc]" value="${escapeAttr(card.desc)}" placeholder="Description" required>
                </div>
                <div class="col-md-1 d-flex align-items-end" style="padding-top: 22px;">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-warranty-card" title="Remove">
                        <i class="fa fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
    }

    function renderBulletRow(containerSelector, fieldName, index, value, placeholder, removeClass) {
        return `
            <div class="row g-1 align-items-center mb-1 ${removeClass}-row">
                <div class="col-md-11 custom-input-group">
                    <input type="text" class="form-control" name="${fieldName}[${index}]" value="${escapeAttr(value)}" placeholder="${escapeAttr(placeholder)}" required>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-sm btn-outline-danger ${removeClass}" title="Remove">
                        <i class="fa fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
    }

    function reindexWarrantyCards() {
        $('#warrantyCardsContainer .warranty-card-row').each(function(idx) {
            $(this).find('input').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    $(this).attr('name', name.replace(/warranty_cards\[\d+\]/, `warranty_cards[${idx}]`));
                }
            });
        });
    }

    function reindexBulletRows(containerSelector, fieldName) {
        $(`${containerSelector} input`).each(function(idx) {
            $(this).attr('name', `${fieldName}[${idx}]`);
        });
    }

    function populateForm(terms) {
        const cardsHtml = (terms.warranty_cards && terms.warranty_cards.length ? terms.warranty_cards : [{ big: '', title: '', desc: '' }])
            .map((card, idx) => renderWarrantyCardRow(idx, card))
            .join('');
        $('#warrantyCardsContainer').html(cardsHtml);

        const exclusionsHtml = (terms.warranty_exclusions && terms.warranty_exclusions.length ? terms.warranty_exclusions : [''])
            .map((line, idx) => renderBulletRow('#exclusionsContainer', 'warranty_exclusions', idx, line, 'Enter exclusion point', 'remove-exclusion'))
            .join('');
        $('#exclusionsContainer').html(exclusionsHtml);

        const pay0 = (terms.payment_terms && terms.payment_terms[0]) || { percentage: '', label: '' };
        const pay1 = (terms.payment_terms && terms.payment_terms[1]) || { percentage: '', label: '' };
        $('#payment_pct_0').val(pay0.percentage || '');
        $('#payment_label_0').val(pay0.label || '');
        $('#payment_pct_1').val(pay1.percentage || '');
        $('#payment_label_1').val(pay1.label || '');

        $('#validity_days').val(terms.validity_days || 7);

        const deliveryHtml = (terms.delivery_terms && terms.delivery_terms.length ? terms.delivery_terms : [''])
            .map((line, idx) => renderBulletRow('#deliveryContainer', 'delivery_terms', idx, line, 'Enter delivery, insurance or validity point', 'remove-delivery'))
            .join('');
        $('#deliveryContainer').html(deliveryHtml);
    }

    $(function() {
        initEditor();
        populateForm(initialTerms);
    });

    $('#addWarrantyCardBtn').on('click', function() {
        const idx = $('#warrantyCardsContainer .warranty-card-row').length;
        $('#warrantyCardsContainer').append(renderWarrantyCardRow(idx, { big: '', title: '', desc: '' }));
    });

    $(document).on('click', '.remove-warranty-card', function() {
        if ($('#warrantyCardsContainer .warranty-card-row').length <= 1) {
            toastr.warning('At least one additional warranty box is required.', 'Warning');
            return;
        }
        $(this).closest('.warranty-card-row').remove();
        reindexWarrantyCards();
    });

    $('#addExclusionBtn').on('click', function() {
        const idx = $('#exclusionsContainer .remove-exclusion-row').length;
        $('#exclusionsContainer').append(renderBulletRow('#exclusionsContainer', 'warranty_exclusions', idx, '', 'Enter exclusion point', 'remove-exclusion'));
    });

    $(document).on('click', '.remove-exclusion', function() {
        if ($('#exclusionsContainer .remove-exclusion-row').length <= 1) {
            toastr.warning('At least one warranty exclusion is required.', 'Warning');
            return;
        }
        $(this).closest('.remove-exclusion-row').remove();
        reindexBulletRows('#exclusionsContainer', 'warranty_exclusions');
    });

    $('#addDeliveryBtn').on('click', function() {
        const idx = $('#deliveryContainer .remove-delivery-row').length;
        $('#deliveryContainer').append(renderBulletRow('#deliveryContainer', 'delivery_terms', idx, '', 'Enter delivery, insurance or validity point', 'remove-delivery'));
    });

    $(document).on('click', '.remove-delivery', function() {
        if ($('#deliveryContainer .remove-delivery-row').length <= 1) {
            toastr.warning('At least one delivery, insurance & validity point is required.', 'Warning');
            return;
        }
        $(this).closest('.remove-delivery-row').remove();
        reindexBulletRows('#deliveryContainer', 'delivery_terms');
    });

    $('#resetDefaultsBtn').on('click', function() {
        populateForm(currentDefaults);
        toastr.info('Loaded PDF default values. Click Submit to save.', 'Info');
    });

    $(document).on('change', '.form_type', function() {
        const value = $('.form_type:checked').val();
        const url = "{{ route('policy.show', 'id') }}".replace('id', 2);
        $(".server-error-msg, .custom-error").remove();
        $("#error_policy").html('');

        if (value === 'trading') {
            $('#structuredTermsSection').addClass('d-none');
            $('#resetDefaultsBtn').addClass('d-none');
            $('#tradingSection').removeClass('d-none');
        } else {
            $('#tradingSection').addClass('d-none');
            $('#structuredTermsSection').removeClass('d-none');
            $('#resetDefaultsBtn').removeClass('d-none');
        }

        $.ajax({
            url: url,
            type: 'GET',
            dataType: 'json',
            data: {
                form_type: value
            },
            success: function(response) {
                if (!response.status) {
                    return;
                }
                if (value === 'trading') {
                    initEditor(response.policy ? (response.policy.policy || '') : '');
                } else {
                    currentDefaults = response.defaults;
                    populateForm(response.terms_data);
                }
            },
            error: function() {
                toastr.error("{{ __('message.Something went wrong. Please try again.') }}", "{{ __('message.Error') }}");
            }
        });
    });

    $("#form").validate({
        errorElement: "p",
        errorClass: "text-danger mb-0 custom-error",
        highlight: function(element) {
            $(element).addClass('is-invalid');
        },
        unhighlight: function(element) {
            $(element).removeClass('is-invalid');
        },
        errorPlacement: function(error, element) {
            $(element).closest('.custom-input-group').append(error);
        }
    });

    $(document).on('click', '.save', function() {
        const selectedType = $('.form_type:checked').val();

        if (selectedType === 'trading') {
            const code = $('#editor').summernote('code');
            $('#editor').val(code);
            if ($('#editor').summernote('isEmpty')) {
                $('#error_policy').html('<p class="text-danger mb-0">Enter Policy</p>');
                toastr.warning("{{ __('message.Please input proper data.') }}", "{{ __('message.Warning') }}");
                return false;
            }
        } else if (!$("#form").valid()) {
            return false;
        }

        const formData = new FormData($("#form")[0]);
        if (selectedType === 'trading') {
            formData.set('policy', $('#editor').summernote('code'));
        }

        $.ajax({
            type: "POST",
            url: "{{ route('policy.store') }}",
            data: formData,
            dataType: 'json',
            cache: false,
            contentType: false,
            processData: false,
            beforeSend: function() {
                $(".server-error-msg").remove();
                $("#error_policy").html('');
                $(".save").html(`<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> {{ __('message.Wait') }}`);
                $(".save").attr('disabled', true);
            },
            success: function(response) {
                $(".save").html("{{ __('message.Submit') }}");
                $(".save").attr('disabled', false);
                if (response.server_error || (response.status === false && !response.errors)) {
                    toastr.error("{{ __('message.Something went wrong. Please try again.') }}", "{{ __('message.Error') }}");
                } else if (response.status === false) {
                    $.each(response.errors, function(key, value) {
                        if (key === 'policy') {
                            $('#error_policy').html(`<p class="text-danger mb-0">${value[0]}</p>`);
                            return;
                        }
                        const bracketName = key.replace(/\.(\d+|\w+)/g, '[$1]');
                        const input = $(`[name="${bracketName}"]`);
                        if (input.length) {
                            input.closest('.custom-input-group').append(`<p class="text-danger mb-0 server-error-msg">${value[0]}</p>`);
                        }
                    });
                    toastr.warning("{{ __('message.Please input proper data.') }}", "{{ __('message.Warning') }}");
                } else {
                    toastr.success(response.message, "{{ __('message.Success') }}");
                    setTimeout(function() {
                        location.href = response.data;
                    }, 1000);
                }
            },
            error: function() {
                $(".save").html("{{ __('message.Submit') }}");
                $(".save").attr('disabled', false);
                toastr.error("{{ __('message.Something went wrong. Please try again.') }}", "{{ __('message.Error') }}");
            }
        });
    });
</script>
@endsection
