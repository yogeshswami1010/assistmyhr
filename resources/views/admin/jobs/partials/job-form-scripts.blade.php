@php
    $isEdit = $isEdit ?? false;
    $jobFormSaveUrl = $isEdit
        ? tenant_route('admin.jobs.update', ['job' => $job->id], false)
        : tenant_route('admin.jobs.store', [], false);
@endphp
@push('footer-script')
    <script src="{{ asset('assets/node_modules_files/select2/dist/js/select2.full.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('assets/node_modules_files/moment/moment.js') }}" type="text/javascript"></script>
    <script src="{{ asset('assets/node_modules_files/bootstrap-material-datetimepicker/js/bootstrap-material-datetimepicker.js') }}" type="text/javascript"></script>

    <script>
        (function () {
            if (!$('#createForm').length) {
                return;
            }

            window.closeJobAuxModal = function () {
                var $m = $('#addDepartmentModal');
                if ($m.length) {
                    $m.addClass('hidden').css({ display: '', visibility: '', opacity: '' });
                }
            };

            var jobFormSaveUrl = @json($jobFormSaveUrl);
            var txtJobTitle = @json(__('modules.jobs.jobTitle'));
            var txtActive = @json(__('app.active'));
            var txtInactive = @json(__('app.inactive'));
            var txtOpenings = @json(__('modules.front.openings'));
            var linkUrlPrompt = @json(__('modules.jobs.linkUrlPrompt'));

            function jobRichSyncField(editorId, textareaId) {
                var $ed = $('#' + editorId);
                var $ta = $('#' + textareaId);
                if ($ed.length && $ta.length) {
                    $ta.val($ed.html());
                }
            }

            function jobRichSyncAll() {
                jobRichSyncField('job_description_editor', 'job_description');
                jobRichSyncField('job_requirement_editor', 'job_requirement');
            }

            function jobRichInitEditor(editorId, textareaId) {
                var $ta = $('#' + textareaId);
                var $ed = $('#' + editorId);
                if (!$ta.length || !$ed.length) {
                    return;
                }
                var html = $ta.val() || '';
                if (html.trim() === '') {
                    $ed.empty();
                } else {
                    $ed.html(html);
                }
            }

            $(document).on('mousedown', '.job-rte-btn', function (e) {
                // Keep the selected text active when using the toolbar.
                e.preventDefault();
            });

            $(document).on('click', '.job-rte-btn', function (e) {
                e.preventDefault();
                var $ed = $(this).closest('.job-rich-field').find('.job-rich-editor-editor');
                var el = $ed[0];
                if (!el) {
                    return;
                }
                el.focus();
                var cmd = $(this).data('cmd');
                if (cmd === 'createLink') {
                    var url = prompt(linkUrlPrompt);
                    if (url) {
                        document.execCommand('createLink', false, url);
                    }
                } else if (cmd === 'increaseFontSize' || cmd === 'decreaseFontSize') {
                    var currentSize = parseInt(document.queryCommandValue('fontSize'), 10) || 3;
                    var nextSize = Math.max(1, Math.min(7, currentSize + (cmd === 'increaseFontSize' ? 1 : -1)));
                    document.execCommand('fontSize', false, String(nextSize));
                } else if (cmd) {
                    document.execCommand(cmd, false, $(this).data('value') || null);
                }
                jobRichSyncAll();
            });

            $('#job_description_editor, #job_requirement_editor').on('input', function () {
                jobRichSyncAll();
            });

            if (typeof $.fn.iCheck === 'function') {
                $('input[type="checkbox"].flat-red').iCheck({
                    checkboxClass: 'icheckbox_flat-blue',
                });
            }

            var jobFormSelect2Opts = {
                width: '100%',
                dropdownCssClass: 'job-form-select2-dd',
            };

            function initJobFormSelect2() {
                $('#createForm select.select2').each(function () {
                    var $s = $(this);
                    if ($s.data('select2')) {
                        $s.select2('destroy');
                    }
                    $s.select2({...jobFormSelect2Opts, closeOnSelect: !$s.is('#work_experience')});
                });
            }

            function reinitJobSkillsSelect2() {
                var $js = $('#job_skills');
                if ($js.data('select2')) {
                    $js.select2('destroy');
                }
                $js.select2(jobFormSelect2Opts);
            }

            initJobFormSelect2();

            if (typeof $.fn.bootstrapMaterialDatePicker === 'function') {
                $('#date-end').bootstrapMaterialDatePicker({ weekStart: 0, time: false });
                $('#date-start').bootstrapMaterialDatePicker({ weekStart: 0, time: false }).on('change', function (e, date) {
                    $('#date-end').bootstrapMaterialDatePicker('setMinDate', date);
                    @if (! $isEdit)
                        $('#date-end').val(moment(date).add(1, 'month').format('YYYY-MM-DD'));
                    @endif
                    jobFormPreviewRefresh();
                });
                $('#date-end').on('change', function () {
                    jobFormPreviewRefresh();
                });
            }

            $('#category_id').on('change', function (event, draftFields) {
                var id = $(this).val();
                var url = @json(tenant_route('admin.job-categories.getSkills', ['categoryId' => 'CATEGORY_ID'], false))
                    .replace('CATEGORY_ID', encodeURIComponent(id));
                var selectedQuestions = $('#job-questions-box input[name="question[]"]:checked').map(function () {
                    return $(this).val();
                }).get();
                $.easyAjax({
                    url: url,
                    data: {
                        selected_questions: selectedQuestions
                    },
                    success: function (response) {
                        $('#job_skills').html(response.data);
                        if (typeof response.questions_html !== 'undefined') {
                            $('#job-questions-box').html(response.questions_html);
                            if (typeof $.fn.iCheck === 'function') {
                                $('#job-questions-box input[type="checkbox"].flat-red').iCheck({
                                    checkboxClass: 'icheckbox_flat-blue',
                                });
                            }
                        }
                        if (draftFields) {
                            restoreJobDraftFields(draftFields, '#job_skills, #job-questions-box input');
                        }
                        reinitJobSkillsSelect2();
                        jobFormPreviewRefresh();
                    },
                });
            });

            function setPayTypeLabels() {
                switch ($('#paytype').val()) {
                    case 'Starting':
                        $('#start_amt label').html("{{ __('modules.jobs.startingSalary') }}");
                        break;
                    case 'Maximum':
                        $('#start_amt label').html("{{ __('modules.jobs.maximumSalary') }}");
                        break;
                    case 'Exact Amount':
                        $('#start_amt label').html("{{ __('modules.jobs.exactSalary') }}");
                        break;
                    default:
                        $('#start_amt label').html("{{ __('modules.jobs.startingSalary') }}");
                }
            }

            function applyPayTypeVisibility() {
                var pt = $('#paytype').val();
                if (!pt) {
                    $('#amount_field, #payaccording').addClass('hidden');
                    return;
                }
                if (pt != 'Range') {
                    $('#amount_field, #payaccording').removeClass('hidden');
                    $('#end_amt').addClass('hidden');
                    setPayTypeLabels();
                } else {
                    $('#start_amt label').html("{{ __('modules.jobs.startingSalary') }}");
                    $('#amount_field, #end_amt, #payaccording').removeClass('hidden');
                }
            }

            $('#amount_field, #payaccording').addClass('hidden');
            @if ($job && $job->pay_type && $job->pay_type != 'Range')
                $('#amount_field, #payaccording').removeClass('hidden');
                $('#end_amt').addClass('hidden');
                setPayTypeLabels();
            @elseif ($job && $job->pay_type == 'Range')
                $('#amount_field, #end_amt, #payaccording').removeClass('hidden');
            @endif

            $('#paytype').on('change', function () {
                applyPayTypeVisibility();
            });

            function jobFormPreviewRefresh() {
                var title = ($('#title').val() || '').trim() || txtJobTitle;
                $('#job-preview-title').text(title);

                var companyTxt = $('#company option:selected').text().trim();
                $('#job-preview-company').text(companyTxt && companyTxt !== '—' ? companyTxt : '—');

                var jt = $('#job_type option:selected').text().trim();
                $('#job-preview-type').text(jt && jt !== '—' ? jt : '—');

                var catId = $('#category_id').val();
                $('#job-preview-category').text(catId ? $('#category_id option:selected').text().trim() : '—');

                var location = ($('#location_new').val() || '').trim();
                $('#job-preview-location').text(location || '—');

                var n = parseInt($('#total_positions').val(), 10) || 0;
                $('#job-preview-openings').text(n > 0 ? (n + ' ' + txtOpenings) : '—');

                var ds = ($('#date-start').val() || '').trim();
                var de = ($('#date-end').val() || '').trim();
                $('#job-preview-dates').text(ds && de ? (ds + ' – ' + de) : (ds || de || '—'));

                var st = $('#status').val();
                var $badge = $('#job-preview-status');
                if (st === 'inactive') {
                    $badge.removeClass('bg-emerald-50 text-emerald-600').addClass('bg-slate-100 text-slate-500');
                    $badge.text(txtInactive);
                } else {
                    $badge.removeClass('bg-slate-100 text-slate-500').addClass('bg-emerald-50 text-emerald-600');
                    $badge.text(txtActive);
                }

                var skills = $('#job_skills option:selected').map(function () {
                    return $(this).text().trim();
                }).get().filter(Boolean);
                $('#job-preview-skills').text(skills.length ? skills.join(' · ') : '—');
            }

            $('#title, #company, #category_id, #job_type, #total_positions, #status').on('change input', jobFormPreviewRefresh);
            $('#location_new').on('input change', jobFormPreviewRefresh);
            $('#job_skills').on('change', jobFormPreviewRefresh);

            $('.job-pos-minus').on('click', function () {
                var $i = $('#total_positions');
                var v = Math.max(1, Math.min(999, (parseInt($i.val(), 10) || 1) - 1));
                $i.val(v).trigger('change');
            });
            $('.job-pos-plus').on('click', function () {
                var $i = $('#total_positions');
                var v = Math.max(1, Math.min(999, (parseInt($i.val(), 10) || 1) + 1));
                $i.val(v).trigger('change');
            });

            @include('admin.jobs.partials.job-form-autosave')

            $(document).ready(function () {
                jobRichInitEditor('job_description_editor', 'job_description');
                jobRichInitEditor('job_requirement_editor', 'job_requirement');
                jobRichSyncAll();

                jobFormPreviewRefresh();

                $('#addJobType').click(function () {
                    var url = @json(tenant_route('admin.job-type.create', [], false));
                    $('#job-aux-modal-title').text(@json(__('modules.jobs.jobType')));
                    $.ajaxModal('#addDepartmentModal', url);
                });

                const $addExperience = $('#addWorkExperience');
                const $experienceInput = $('#work_experience_new');

                function setExperienceEditor(open) {
                    $('#new-work-experience-wrapper').toggleClass('hidden', !open);
                    $addExperience.attr('aria-expanded', String(open));
                    $experienceInput.prop('disabled', !open);
                    if (open) {
                        $experienceInput.trigger('focus');
                    } else {
                        $experienceInput.val('');
                        $addExperience.trigger('focus');
                    }
                }

                $addExperience.on('click', function () {
                    setExperienceEditor($addExperience.attr('aria-expanded') !== 'true');
                });
                $('#reset-work-experience').on('click', function () {
                    setExperienceEditor(false);
                });
                $('#add-work-experience-inline').on('click', function () {
                    const name = $experienceInput.val().trim();
                    if (!name) { $experienceInput.trigger('focus'); return; }

                    const select = document.getElementById('work_experience');
                    let option = Array.from(select.options).find(item => item.text.trim().toLowerCase() === name.toLowerCase());
                    if (!option) {
                        option = new Option(name, 'new:' + name);
                        select.add(option);
                    }
                    option.selected = true;
                    $(select).trigger('change');
                    setExperienceEditor(false);
                });
                $experienceInput.on('keydown', function (event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        $('#add-work-experience-inline').trigger('click');
                    }
                });
                initJobDraftAutosave();
            });

            let savingJob = false;
            $('#save-form, #save-draft').click(function () {
                if (savingJob) {
                    return;
                }
                const saveDraft = this.id === 'save-draft';
                const companySearch = document.getElementById('company_location_search');
                const companyLocation = document.getElementById('company_location_selected');
                if (document.getElementById('location_new')?.dataset.locationLookupPending ||
                    companyLocation?.dataset.locationLookupPending) {
                    return;
                }
                if (companySearch && companySearch.value !== companyLocation.value) {
                    document.getElementById('company_location_search_status').textContent =
                        @json(__('Select a company location from the Google Maps suggestions.'));
                    companySearch.focus();
                    return;
                }
                jobRichSyncAll();
                savingJob = true;
                $.easyAjax({
                    url: jobFormSaveUrl,
                    sessionExpiredMessage: @json(__('Your session could not be verified. Copy any unsaved changes, then sign in again and reopen this job.')),
                    container: '#createForm',
                    type: 'POST',
                    redirect: true,
                    data: $('#createForm').serialize() + (saveDraft ? '&save_as_draft=1' : ''),
                    success: function (response) {
                        if (response.status === 'success') {
                            clearJobDraftAutosave();
                        }
                    },
                    complete: function () {
                        savingJob = false;
                        $.easyUnblockUI('#createForm');
                    },
                });
            });

        })();
    </script>
@endpush
