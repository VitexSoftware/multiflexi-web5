<?php

declare(strict_types=1);

/**
 * This file is part of the MultiFlexi package
 *
 * https://multiflexi.eu/
 *
 * (c) Vítězslav Dvořák <http://vitexsoftware.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace MultiFlexi\Ui;

/**
 * Description of RunTemplatePanel.
 *
 * @author vitex
 *
 * @no-named-arguments
 */
/**
 * Class RunTemplatePanel.
 *
 * Panel for configuring and displaying RunTemplate options in MultiFlexi.
 */
class RunTemplatePanel extends \Ease\TWB5\Panel
{
    /**
     * @var \MultiFlexi\RunTemplate runTemplate instance for this panel
     */
    private \MultiFlexi\RunTemplate $runtemplate;

    /**
     * Run Template Configuration panel.
     */
    /**
     * RunTemplatePanel constructor.
     *
     * @param \MultiFlexi\RunTemplate $runtemplate runTemplate instance
     */
    public function __construct(\MultiFlexi\RunTemplate $runtemplate)
    {
        $this->runtemplate = $runtemplate;
        $runtemplateId = $runtemplate->getMyKey();
        $runtemplateOptions = new \Ease\TWB5\Row();
        $intervalChoosen = $runtemplate->getDataValue('interv') ?? 'n';
        $crontab = $runtemplate->getDataValue('cron') ?? '';
        $delayChoosen = (int) $runtemplate->getDataValue('delay');
        $intervalChooser = new \MultiFlexi\Ui\IntervalChooser($runtemplateId.'_interval', $intervalChoosen, ['id' => $runtemplateId.'_interval', 'checked' => 'true', 'data-runtemplate' => $runtemplateId]);
        \MultiFlexi\Ui\CrontabInput::includeAssets();

        // Set cron input as disabled by default unless interval is set to 'c' (Custom)
        $cronInputAttribs = ['data-runtemplate' => $runtemplateId];

        if ($intervalChoosen !== 'c') {
            $cronInputAttribs['disabled'] = 'disabled';
            $cronInputAttribs['style'] = 'opacity: 0.5; pointer-events: none;';
        }

        $crontabInput = new \MultiFlexi\Ui\CrontabInput($runtemplateId.'_cron', $crontab, $cronInputAttribs);
        $cronDescription = \MultiFlexi\CronDescriber::describe($intervalChoosen, $crontab);

        $delayChooser = new \MultiFlexi\Ui\DelayChooser($runtemplateId.'_delay', $delayChoosen, ['id' => $runtemplateId.'_delay', 'checked' => 'true', 'data-runtemplate' => $runtemplateId]);
        $executorChooser = new AppExecutorSelect($runtemplate->getApplication(), [], (string) $runtemplate->getDataValue('executor'), ['id' => $runtemplateId.'_executor', 'data-runtemplate' => $runtemplateId]);

        $scheduleButton = new \Ease\TWB5\LinkButton('schedule.php?id='.$runtemplateId, [_('Schedule Launch').'&nbsp;&nbsp;', new \Ease\Html\ImgTag('images/multiflexi-schedule.svg', _('Launch'), ['height' => '30px'])], 'info btn-lg w-100');
        $scheduleButton->addTagClass('text-white d-flex align-items-center justify-content-center shadow-sm');
        $scheduleButton->setTagProperties(['style' => 'background-color: #f49a9a; border-color: #f49a9a; color: white !important;']);

        $launchButton = new \Ease\TWB5\LinkButton('schedule.php?id='.$runtemplateId.'&when=now&executor=Native', [_('Launch now').'&nbsp;&nbsp;', new \Ease\Html\ImgTag('images/multiflexi-execute.svg', _('Launch'), ['height' => '30px'])], 'primary btn-lg w-100');
        $launchButton->addTagClass('text-white d-flex align-items-center justify-content-center shadow-sm mb-1');
        $launchButton->setTagProperties(['style' => 'background-color: #7bc2af; border-color: #7bc2af; color: white !important;']);

        // Launch/schedule buttons follow the "active" switch: the server-rendered state is
        // set here, JavaScript (see #enabler handler) keeps it in sync when the switch moves.
        foreach ([$launchButton, $scheduleButton] as $actionButton) {
            $actionButton->setTagProperties([
                'data-href' => $actionButton->getTagProperty('href'),
                'data-disabled-title' => _('RunTemplate is disabled'),
            ]);
            $actionButton->addTagClass('rt-launch-btn');
        }

        if (!$runtemplate->getDataValue('active')) {
            foreach ([$launchButton, $scheduleButton] as $disabledButton) {
                $disabledButton->setTagProperties(['href' => '#', 'aria-disabled' => 'true', 'tabindex' => '-1', 'title' => _('RunTemplate is disabled'), 'style' => $disabledButton->getTagProperty('style').' pointer-events: none; opacity: 0.4; filter: grayscale(1);']);
                $disabledButton->addTagClass('disabled');
            }
        }

        $statsCards = new \MultiFlexi\Ui\RunTemplateStatsCards($runtemplate);

        // Same server-side DataTable as jobs.php (RBAC aware), narrowed to this run template;
        // the filter travels to ajax2db.php in the data source URL. A run template fixes
        // its app and company too, so all three columns are hidden as constant.
        $jobLister = new \MultiFlexi\FilteredCompanyJobLister();
        $jobLister->setObjectName('RuntemplateJobs');
        $jobLister->filter['runtemplate_id'] = (int) $runtemplate->getMyKey();
        $jobLister->filter['app_id'] = (int) $runtemplate->getDataValue('app_id');
        $jobLister->filter['company_id'] = (int) $runtemplate->getDataValue('company_id');
        $runtemplateJobs = new DBDataTable($jobLister);
        $nameInput = new \Ease\Html\ATag('#', $runtemplate->getRecordName(), ['class' => 'editable', 'style' => 'font-size: xx-large; font-weight: bold; color: #fff;', 'id' => 'name', 'data-pk' => $runtemplate->getMyKey(), 'data-url' => 'runtemplatesave.php', 'data-title' => _('Update RunTemplate name')]);

        // Add note field as WYSIWYG editable textarea
        $noteValue = $runtemplate->getDataValue('note') ?: _('Click to add notes...');
        $noteInput = new \Ease\Html\ATag('#', $noteValue, [
            'class' => 'editable',
            'id' => 'note',
            'data-pk' => $runtemplate->getMyKey(),
            'data-url' => 'runtemplatesave.php',
            'data-type' => 'textarea',
            'data-title' => _('Update RunTemplate notes'),
            'data-wysiwyg' => 'summernote',
            'style' => 'display: block; margin-top: 5px; padding: 5px; border: 1px solid rgba(255,255,255,0.2); border-radius: 4px; min-height: 40px; background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.8);',
        ]);

        // Actions Header
        $headerRow = new \Ease\TWB5\Row();
        $localizedApp = new \MultiFlexi\LocalizedApplication($this->runtemplate->getApplication()->getMyKey());

        $logoCol = $headerRow->addColumn(1, new \Ease\Html\ATag('app.php?id='.$this->runtemplate->getDataValue('app_id'), '⚗️', ['style' => 'font-size: 3rem; text-decoration: none;', 'title' => $localizedApp->getRecordName()]));
        $logoCol->addTagClass('text-center my-auto');

        $titleCol = $headerRow->addColumn(5, [
            new \Ease\Html\SmallTag($localizedApp->getRecordName(), ['class' => 'd-block fw-bold text-uppercase small', 'style' => 'color: rgba(255,255,255,0.6);']),
            $nameInput,
            $noteInput,
        ]);
        $titleCol->addTagClass('my-auto');

        $statusCol = $headerRow->addColumn(3, [
            new \Ease\Html\DivTag([
                new \Ease\Html\DivTag([
                    new \Ease\Html\SmallTag(_('Status'), ['class' => 'fw-bold text-uppercase small', 'style' => 'color: rgba(255,255,255,0.75);']),
                    new \Ease\Html\DivTag([
                        new \Ease\TWB5\Widgets\Toggle('active', $runtemplate->getDataValue('active') ? true : false, $runtemplate->getDataValue('active') ? 'false' : 'true', [
                            'title' => $runtemplate->getDataValue('active') ? _('Enabled') : _('Disabled'),
                            'data-runtemplate' => $runtemplateId,
                            'id' => 'enabler',
                            'data-on' => _('Enabled'),
                            'data-off' => _('Disabled'),
                            'data-onstyle' => 'success',
                            'data-offstyle' => 'danger',
                        ]),
                    ], ['class' => 'rt-status-toggle']),
                ], ['class' => 'd-flex align-items-center justify-content-center gap-3']),
                new \Ease\Html\SpanTag('', ['id' => 'deactivated', 'class' => 'd-block mt-1']),
            ], ['class' => 'p-2 rounded border text-center shadow-sm', 'style' => 'background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2) !important; color: rgba(255,255,255,0.8);']),
        ]);
        $statusCol->addTagClass('my-auto');

        $actionsCol = $headerRow->addColumn(3, [
            new \Ease\Html\DivTag([
                $launchButton,
                $scheduleButton,
            ], ['class' => 'btn-group-vertical w-100 shadow-sm']),
        ]);
        $actionsCol->addTagClass('my-auto');

        // Dashboard Tab Content
        $dashboardContent = new \Ease\TWB5\Row();
        $dashboardContent->addColumn(12, $statsCards);

        // Scheduling Tab Content
        $schedulingContent = new \Ease\TWB5\Row();
        $schedulingContent->addColumn(6, [
            new \Ease\Html\H5Tag(_('Interval & Persistence')),
            new \Ease\Html\DivTag([
                new \Ease\Html\StrongTag(_('Interval')), $intervalChooser, '<br>',
                new \Ease\Html\StrongTag(_('Cron Expression')), $crontabInput,
                $cronDescription !== null ? new \Ease\Html\SmallTag($cronDescription, ['class' => 'text-muted d-block mt-1']) : '',
                '<br>',
                new \Ease\Html\StrongTag(_('Startup Delay')), $delayChooser,
            ], ['class' => 'card card-body bg-body-tertiary']),
        ]);
        $schedulingContent->addColumn(6, [
            new \Ease\Html\H5Tag(_('Execution Environment')),
            new \Ease\Html\DivTag([
                new \Ease\Html\StrongTag(_('Executor')), $executorChooser,
            ], ['class' => 'card card-body bg-body-tertiary']),
        ]);

        // ── Task SLA & Retry ────────────────────────────────────────────────────
        $slaFields = [
            [
                'id' => $runtemplateId.'_deadline_offset',
                'name' => 'deadline_offset',
                'label' => _('Deadline Offset'),
                'display' => (string) ($runtemplate->getDataValue('deadline_offset') ?? ''),
                'hint' => _('+3h or 08:00 — empty means window end'),
                'type' => 'text',
            ],
            [
                'id' => $runtemplateId.'_max_attempts',
                'name' => 'max_attempts',
                'label' => _('Max Attempts'),
                'display' => (string) ($runtemplate->getDataValue('max_attempts') ?? 1),
                'hint' => _('per task window'),
                'type' => 'text',
            ],
            [
                'id' => $runtemplateId.'_retry_backoff',
                'name' => 'retry_backoff',
                'label' => _('Retry Backoff'),
                'display' => (string) ($runtemplate->getDataValue('retry_backoff') ?? 'none'),
                'hint' => _('spacing strategy'),
                'type' => 'select',
            ],
            [
                'id' => $runtemplateId.'_retry_min_gap',
                'name' => 'retry_min_gap',
                'label' => _('Retry Min Gap'),
                'display' => (string) ($runtemplate->getDataValue('retry_min_gap') ?? 0),
                'hint' => _('seconds between retries'),
                'type' => 'text',
            ],
            [
                'id' => $runtemplateId.'_allow_late',
                'name' => 'allow_late',
                'label' => _('Allow Late'),
                'display' => $runtemplate->getDataValue('allow_late') ? _('Yes') : _('No'),
                'hint' => _('count post-deadline success'),
                'type' => 'select',
            ],
        ];

        $slaInner = new \Ease\TWB5\Row();
        $slaInner->addTagClass('g-3');

        foreach ($slaFields as $f) {
            $editLink = new \Ease\Html\ATag('#', $f['display'] ?: '—', [
                'id' => $f['id'],
                'class' => 'sla-editable',
                'data-name' => $f['name'],
                'data-pk' => $runtemplateId,
                'data-url' => 'runtemplatesave.php',
                'data-title' => $f['label'],
                'data-type' => $f['type'],
            ]);
            $cell = new \Ease\Html\DivTag([
                new \Ease\Html\SmallTag($f['label'], ['class' => 'd-block fw-bold text-muted mb-1']),
                $editLink,
                new \Ease\Html\SmallTag($f['hint'], ['class' => 'd-block text-muted mt-1']),
            ]);
            $slaInner->addColumn(2, $cell);
        }

        $slaRow = new \Ease\TWB5\Row();
        $slaRow->addTagClass('mt-3');
        $slaRow->addColumn(12, [
            new \Ease\Html\H5Tag('🎯 '._('Task SLA & Retry')),
            new \Ease\Html\DivTag($slaInner, ['class' => 'card card-body bg-body-tertiary']),
        ]);

        $runtemplateBottom = new \Ease\TWB5\Row();

        if ($runtemplate->getMyKey()) {
            $runtemplateBottom->addColumn(6, new RuntemplateCloneForm($runtemplate));
            $runtemplateBottom->addColumn(6, new RuntemplatePopulateForm($runtemplate));

            $dangerZone = new \Ease\Html\DivTag([
                new \Ease\Html\H5Tag('⚠️ '._('Danger Zone')),
                new RuntemplateDeleteForm($runtemplate),
            ], ['class' => 'danger-zone']);
            $runtemplateBottom->addColumn(12, $dangerZone);
        }

        $this->addCSS(<<<'CSS'
            .danger-zone { margin-top: 1.5rem; padding: 1rem 1.25rem; border: 1px solid var(--bs-danger-border-subtle); border-radius: 8px; background: var(--bs-danger-bg-subtle); color: var(--bs-body-color); }
            .danger-zone h5 { color: var(--bs-danger-text-emphasis); margin-bottom: 0.75rem; }
            .danger-zone .form-check { margin-bottom: 0.75rem; }
            .runtemplate-tabs .card-header { background: var(--bs-tertiary-bg); border-bottom: 1px solid var(--bs-border-color); }
            .runtemplate-tabs .card-header, .runtemplate-tabs .card-header * { color: var(--bs-body-color) !important; }
            .runtemplate-tabs .card-header .text-muted { color: var(--bs-secondary-color) !important; }
            .runtemplate-tabs .card-header .editable { color: var(--bs-link-color) !important; }
            .runtemplate-tabs .card-header .bg-light { background-color: var(--bs-body-bg) !important; }
            .runtemplate-tabs .nav-tabs { border-bottom: 2px solid var(--bs-primary); margin-bottom: 1rem; }
            .runtemplate-tabs .nav-link { font-weight: 500; color: var(--bs-secondary-color); border: none; padding: 0.75rem 1.25rem; }
            .runtemplate-tabs .nav-link:hover { color: var(--bs-body-color); }
            .runtemplate-tabs .nav-link.active { color: var(--bs-link-color); border-bottom: 3px solid var(--bs-primary); background: transparent; }
            .btn-group-vertical > .btn { border-radius: 4px !important; margin-bottom: 2px; }
            .rt-status-toggle .toggle { min-height: 3rem !important; height: 3rem !important; border-width: 0; transition: box-shadow 160ms ease-in-out, filter 160ms ease-in-out; }
            .rt-status-toggle .toggle:not(.off) { box-shadow: 0 0 0.35rem rgba(25, 135, 84, 0.75), 0 0 1rem rgba(25, 135, 84, 0.65) !important; }
            .rt-status-toggle .toggle.off { box-shadow: 0 0 0.35rem rgba(220, 53, 69, 0.8), 0 0 1rem rgba(220, 53, 69, 0.65) !important; }
            .rt-status-toggle .toggle .toggle-group,
            .rt-status-toggle .toggle .toggle-group > .btn { min-height: 3rem !important; height: 3rem !important; line-height: 2rem !important; }
CSS);
        $this->addTagClass('runtemplate-tabs');

        parent::__construct($headerRow, 'default', null, $runtemplateBottom);

        $this->includeJavaScript('js/bootstrap-editable.js');
        $this->includeCss('css/bootstrap-editable.css');
        $this->includeJavaScript('js/summernote-bs4.min.js');
        $this->includeCss('css/summernote-bs4.min.css');
        $this->addJavaScript("$.fn.editable.defaults.mode = 'inline';");

        $this->addJavaScript(<<<'EOD'
      $.fn.editableform.buttons =
        '<button type="submit" class="btn btn-primary btn-sm editable-submit">' +
        '<i class="fa fa-fw fa-check"></i>' +
        '</button>' +
        '<button type="button" class="btn btn-inverse btn-sm editable-cancel">' +
        '<i class="fa fa-fw fa-times"></i>' +
        '</button>'
EOD);

        $runtemplateTabs = new \Ease\TWB5\Tabs();
        $runtemplateTabs->addTab('📊 '._('Dashboard'), $dashboardContent);
        $runtemplateTabs->addTab('📅 '._('Scheduling'), [$schedulingContent, $slaRow]);
        $runtemplateTabs->addTab('⚙️ '._('Configuration'), [new RuntemplateConfigForm($runtemplate)]);
        $runtemplateTabs->addTab('🏁 '._('Jobs'), $runtemplateJobs);
        // The jobs DataTable is built while its tab is hidden: fix column widths once shown
        $this->addJavaScript(<<<'JS'
document.addEventListener('shown.bs.tab', function () {
    if ($.fn.dataTable) {
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    }
});
JS);
        $runtemplateTabs->addTab('📋 '._('Tasks'), [new RuntemplateTaskMetrics($runtemplate), new TasksTable('all', $runtemplateId)]);
        $runtemplateTabs->addTab('🔐 '._('Environment'), [new EnvironmentView($runtemplate->credentialsEnvironment()), new RunTemplateDotEnv($runtemplate)]);

        $this->addItem($runtemplateTabs);
    }

    /**
     * Finalizes the panel by adding JavaScript and Bootstrap integration.
     */
    public function finalize(): void
    {
        \Ease\TWB5\Part::twBootstrapize();
        $csrfToken = isset($GLOBALS['csrfProtection']) ? $GLOBALS['csrfProtection']->generateToken() : '';
        $noneLabel = _('None');
        $fixedLabel = _('Fixed');
        $linearLabel = _('Linear');
        $exponentialLabel = _('Exponential');
        $noLabel = _('No');
        $yesLabel = _('Yes');

        // Configure editable to send CSRF token
        $this->addJavaScript(<<<EOD
// Configure editable to send CSRF token
$.fn.editable.defaults.ajaxOptions = {
    beforeSend: function(xhr) {
        xhr.setRequestHeader('X-CSRF-Token', '{$csrfToken}');
    }
};

// Also add CSRF token to POST data for editable
$.fn.editable.defaults.params = function(params) {
    params.csrf_token = '{$csrfToken}';
    return params;
};

// Initialize all editable fields with CSRF token configuration
$(document).ready(function() {
    // Initialize regular editable fields (name field)
    $('.editable').not('#note').editable();

    // SLA inline-editable fields (text/number)
    $('.sla-editable[data-type="text"]').editable();

    // retry_backoff select
    $('#{$this->runtemplate->getMyKey()}_retry_backoff').editable({
        source: [
            {value: 'none',        text: '{$noneLabel}'},
            {value: 'fixed',       text: '{$fixedLabel}'},
            {value: 'linear',      text: '{$linearLabel}'},
            {value: 'exponential', text: '{$exponentialLabel}'}
        ]
    });

    // allow_late select
    $('#{$this->runtemplate->getMyKey()}_allow_late').editable({
        source: [
            {value: '0', text: '{$noLabel}'},
            {value: '1', text: '{$yesLabel}'}
        ]
    });

    // Configure WYSIWYG editor for note field with CSRF token
    $("#note").editable({
        type: "textarea",
        display: function(value, sourceData) {
            $(this).html(value);
        },
        success: function(response, newValue) {
            // Handle successful save
        },
        ajaxOptions: {
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-CSRF-Token', '{$csrfToken}');
            }
        },
        params: function(params) {
            params.csrf_token = '{$csrfToken}';
            return params;
        }
    });

    // Initialize Summernote when editing starts
    $("#note").on("shown.editable", function(e, editable) {
        editable.input.\$input.summernote({
            height: 150,
            toolbar: [
                ["style", ["style"]],
                ["font", ["bold", "italic", "underline", "clear"]],
                ["fontname", ["fontname"]],
                ["color", ["color"]],
                ["para", ["ul", "ol", "paragraph"]],
                ["table", ["table"]],
                ["insert", ["link"]],
                ["view", ["codeview", "help"]]
            ]
        });
    });

    // Cleanup Summernote when editing ends
    $("#note").on("hidden.editable", function(e, reason) {
        if (reason === "save" || reason === "nochange") {
            var summernoteInstance = $(this).find(".note-editable");
            if (summernoteInstance.length) {
                summernoteInstance.summernote("destroy");
            }
        }
    });

    // Initialize cron input state based on current interval selection
    var currentInterval = $('#{$this->runtemplate->getMyKey()}_interval').val();
    var cronElement = $('#{$this->runtemplate->getMyKey()}_cron');

    if (currentInterval === 'c') {
        // Enable cron input for Custom interval
        cronElement.prop('disabled', false);
        cronElement.css({
            'opacity': '1',
            'pointer-events': 'auto'
        });
        console.log('Cron input initialized as enabled for custom interval');
    } else {
        // Disable cron input for other intervals
        cronElement.prop('disabled', true);
        cronElement.css({
            'opacity': '0.5',
            'pointer-events': 'none'
        });
        console.log('Cron input initialized as disabled for interval:', currentInterval);
    }
});
EOD);

        $this->addJavaScript(<<<EOD

// Global variable to store current CSRF token
var currentCsrfToken = '{$csrfToken}';

// Function to refresh CSRF token
function refreshCsrfToken() {
    return new Promise(function(resolve, reject) {
        \$.get('getcsrf.php', function(data) {
            if (data && data.csrf_token) {
                currentCsrfToken = data.csrf_token;
                resolve(data.csrf_token);
            } else {
                reject('Failed to get CSRF token');
            }
        }).fail(function() {
            reject('CSRF token request failed');
        });
    });
}

$('#{$this->runtemplate->getMyKey()}_interval').change( function(event, state) {

    var intervalValue = $(this).val();
    var cronElement = $('#{$this->runtemplate->getMyKey()}_cron');

    // Enable/disable cron input based on interval selection
    if (intervalValue === 'c') {
        // Enable cron input for Custom interval
        cronElement.prop('disabled', false);
        cronElement.css({
            'opacity': '1',
            'pointer-events': 'auto'
        });
        console.log('Cron input enabled for custom interval');
    } else {
        // Disable cron input for other intervals
        cronElement.prop('disabled', true);
        cronElement.css({
            'opacity': '0.5',
            'pointer-events': 'none'
        });
        console.log('Cron input disabled for interval:', intervalValue);
    }

    $.ajax({
        url: 'rtinterval.php',
        data: {
            runtemplate: $(this).attr("data-runtemplate"),
            interval: intervalValue,
            csrf_token: currentCsrfToken
        },
        error: function(xhr) {
            if (xhr.status === 403 || xhr.status === 400) {
                // CSRF token might be expired, try to refresh and retry
                refreshCsrfToken().then(function(newToken) {
                    $.ajax({
                        url: 'rtinterval.php',
                        data: {
                            runtemplate: $('#{$this->runtemplate->getMyKey()}_interval').attr("data-runtemplate"),
                            interval: $('#{$this->runtemplate->getMyKey()}_interval').val(),
                            csrf_token: newToken
                        },
                        success: function(data) {
                            $('#{$this->runtemplate->getMyKey()}_interval').after( "💾" );
                            console.log("saved after retry");
                        },
                        error: function() {
                            $('#{$this->runtemplate->getMyKey()}_interval').after( "⚰️" );
                            console.log("not saved even after retry");
                        },
                        type: 'POST'
                    });
                }).catch(function() {
                    $('#{$this->runtemplate->getMyKey()}_interval').after( "⚰️" );
                    console.log("CSRF token refresh failed");
                });
            } else {
                $('#{$this->runtemplate->getMyKey()}_interval').after( "⚰️" );
                console.log("not saved");
            }
        },

        success: function(data) {
            $('#{$this->runtemplate->getMyKey()}_interval').after( "💾" );
            console.log("saved");
            // Refresh CSRF token for subsequent requests
            refreshCsrfToken();
        },
            type: 'POST'
        });
});

EOD);

        $this->addJavaScript(<<<EOD

$('#{$this->runtemplate->getMyKey()}_delay').change( function(event, state) {

$.ajax({
   url: 'rtdelay.php',
        data: {
                runtemplate: $(this).attr("data-runtemplate"),
                delay: $(this).val(),
                csrf_token: currentCsrfToken
        },
        error: function(xhr) {
            if (xhr.status === 403 || xhr.status === 400) {
                // CSRF token might be expired, try to refresh and retry
                refreshCsrfToken().then(function(newToken) {
                    $.ajax({
                        url: 'rtdelay.php',
                        data: {
                            runtemplate: $('#{$this->runtemplate->getMyKey()}_delay').attr("data-runtemplate"),
                            delay: $('#{$this->runtemplate->getMyKey()}_delay').val(),
                            csrf_token: newToken
                        },
                        success: function(data) {
                            $('#{$this->runtemplate->getMyKey()}_delay').after( "💾" );
                            console.log("saved after retry");
                        },
                        error: function() {
                            $('#{$this->runtemplate->getMyKey()}_delay').after( "⚰️" );
                            console.log("not saved even after retry");
                        },
                        type: 'POST'
                    });
                }).catch(function() {
                    $('#{$this->runtemplate->getMyKey()}_delay').after( "⚰️" );
                    console.log("CSRF token refresh failed");
                });
            } else {
                $('#{$this->runtemplate->getMyKey()}_delay').after( "⚰️" );
                console.log("not saved");
            }
        },

        success: function(data) {
            $('#{$this->runtemplate->getMyKey()}_delay').after( "💾" );
            console.log("saved");
            // Refresh CSRF token for subsequent requests
            refreshCsrfToken();
        },
            type: 'POST'
        });
});

EOD);

        $this->addJavaScript(<<<EOD

$('#{$this->runtemplate->getMyKey()}_executor').change( function(event, state) {

$.ajax({
   url: 'rtexecutor.php',
        data: {
                runtemplate: $(this).attr("data-runtemplate"),
                executor: $(this).val(),
                csrf_token: currentCsrfToken
        },
        error: function(xhr) {
            if (xhr.status === 403 || xhr.status === 400) {
                // CSRF token might be expired, try to refresh and retry
                refreshCsrfToken().then(function(newToken) {
                    $.ajax({
                        url: 'rtexecutor.php',
                        data: {
                            runtemplate: $('#{$this->runtemplate->getMyKey()}_executor').attr("data-runtemplate"),
                            executor: $('#{$this->runtemplate->getMyKey()}_executor').val(),
                            csrf_token: newToken
                        },
                        success: function(data) {
                            $('#{$this->runtemplate->getMyKey()}_executor').after( "💾" );
                            console.log("saved after retry");
                        },
                        error: function() {
                            $('#{$this->runtemplate->getMyKey()}_executor').after( "⚰️" );
                            console.log("not saved even after retry");
                        },
                        type: 'POST'
                    });
                }).catch(function() {
                    $('#{$this->runtemplate->getMyKey()}_executor').after( "⚰️" );
                    console.log("CSRF token refresh failed");
                });
            } else {
                $('#{$this->runtemplate->getMyKey()}_executor').after( "⚰️" );
                console.log("not saved");
            }
        },

        success: function(data) {
            $('#{$this->runtemplate->getMyKey()}_executor').after( "💾" );
            console.log("saved");
            // Refresh CSRF token for subsequent requests
            refreshCsrfToken();
        },
            type: 'POST'
        });
});

EOD);

        $this->addJavaScript(<<<'EOD'

function setLaunchButtons(active) {
    $('.rt-launch-btn').each(function () {
        var $btn = $(this);

        if (active) {
            $btn.attr('href', $btn.attr('data-href')).removeAttr('aria-disabled').removeAttr('tabindex').removeAttr('title').removeClass('disabled');
            $btn.css({'pointer-events': '', 'opacity': '', 'filter': ''});
        } else {
            $btn.attr({'href': '#', 'aria-disabled': 'true', 'tabindex': '-1', 'title': $btn.attr('data-disabled-title')}).addClass('disabled');
            $btn.css({'pointer-events': 'none', 'opacity': '0.4', 'filter': 'grayscale(1)'});
        }
    });
}

$('#enabler').on('change', function () {
    setLaunchButtons($(this).prop('checked'));
});

EOD);

        $this->addJavaScript(<<<'EOD'

$('#enabler').change( function(event, state) {

$.ajax({
   url: 'rtactive.php',
        data: {
                runtemplate: $(this).attr("data-runtemplate"),
                active: $(this).val(),
                csrf_token: currentCsrfToken
        },
        error: function(xhr) {
            if (xhr.status === 403 || xhr.status === 400) {
                // CSRF token might be expired, try to refresh and retry
                refreshCsrfToken().then(function(newToken) {
                    $.ajax({
                        url: 'rtactive.php',
                        data: {
                            runtemplate: $('#enabler').attr("data-runtemplate"),
                            active: $('#enabler').val(),
                            csrf_token: newToken
                        },
                        success: function(data) {
                            $('#deactivated').before( "💾" );
                            console.log("saved after retry");
                        },
                        error: function() {
                            $('#deactivated').before( "⚰️" );
                            console.log("not saved even after retry");
                        },
                        type: 'POST'
                    });
                }).catch(function() {
                    $('#deactivated').before( "⚰️" );
                    console.log("CSRF token refresh failed");
                });
            } else {
                $('#deactivated').before( "⚰️" );
                console.log("not saved");
            }
        },

        success: function(data) {
            $('#deactivated').before( "💾" );
            console.log("saved");
            // Refresh CSRF token for subsequent requests
            refreshCsrfToken();
        },
            type: 'POST'
        });
});

EOD);

        $this->addJavaScript(<<<EOD


// Debouncing variables for cron save
var cronSaveTimeout;
var lastSavedCronValue = '';
var isSaving = false;

// Function to get cron value from the custom component
function getCronValue() {
    var cronElement = $('#{$this->runtemplate->getMyKey()}_cron')[0];
    if (cronElement) {
        // For the cron-expression-input web component, get value from the input field inside
        var inputElement = cronElement.querySelector('.cronInsideInput');
        if (inputElement) {
            return inputElement.value || '';
        }

        // Fallback: Try multiple ways to get the value
        return cronElement.value ||
               $(cronElement).attr('value') ||
               $(cronElement).find('input').val() ||
               $(cronElement).data('value') ||
               '';
    }
    return '';
}

// Function to save cron value with debouncing to prevent multiple requests
function saveCronValue() {
    var cronElement = $('#{$this->runtemplate->getMyKey()}_cron');

    // Don't save if the cron input is disabled
    if (cronElement.prop('disabled')) {
        console.log('Skipping save: cron input is disabled');
        return;
    }

    var cronValue = getCronValue();

    console.log('Attempting to save cron value:', cronValue);

    // Don't save if value is empty or just asterisks (default empty cron)
    if (!cronValue || cronValue === '* * * * *' || cronValue.trim() === '') {
        console.log('Skipping save: empty or default cron value');
        return;
    }

    // Don't save if value hasn't changed or we're already saving
    if (cronValue === lastSavedCronValue || isSaving) {
        console.log('Skipping save: unchanged value or save in progress');
        return;
    }

    isSaving = true;
    lastSavedCronValue = cronValue;

    $.ajax({
        url: 'rtcron.php',
        data: {
            runtemplate: $('#{$this->runtemplate->getMyKey()}_cron').attr("data-runtemplate"),
            cron: cronValue,
            csrf_token: currentCsrfToken
        },
        error: function(xhr) {
            console.log('Cron save error:', xhr.status, xhr.responseText);
            isSaving = false;

            if (xhr.status === 403 || xhr.status === 400) {
                // CSRF token might be expired, try to refresh and retry
                refreshCsrfToken().then(function(newToken) {
                    var retryValue = getCronValue();
                    console.log('Retrying with new token, cron value:', retryValue);
                    $.ajax({
                        url: 'rtcron.php',
                        data: {
                            runtemplate: $('#{$this->runtemplate->getMyKey()}_cron').attr("data-runtemplate"),
                            cron: retryValue,
                            csrf_token: newToken
                        },
                        success: function(data) {
                            $('#{$this->runtemplate->getMyKey()}_cron').after( "💾" );
                            console.log("cron saved after retry", retryValue);
                            isSaving = false;
                        },
                        error: function() {
                            $('#{$this->runtemplate->getMyKey()}_cron').after( "⚰️" );
                            console.log("cron not saved even after retry");
                            isSaving = false;
                            // Reset last saved value so it can be retried
                            lastSavedCronValue = '';
                        },
                        type: 'POST'
                    });
                }).catch(function() {
                    $('#{$this->runtemplate->getMyKey()}_cron').after( "⚰️" );
                    console.log("CSRF token refresh failed");
                    isSaving = false;
                    lastSavedCronValue = '';
                });
            } else {
                $('#{$this->runtemplate->getMyKey()}_cron').after( "⚰️" );
                console.log("cron not saved", xhr.status, xhr.responseText);
                lastSavedCronValue = '';
            }
        },

        success: function(data) {
            $('#{$this->runtemplate->getMyKey()}_cron').after( "💾" );
            console.log("cron saved successfully", cronValue);
            isSaving = false;
            // Refresh CSRF token for subsequent requests
            refreshCsrfToken();
        },
            type: 'POST'
        });
}

// Debounced version of save function - prevents multiple rapid saves
function debouncedSaveCronValue() {
    // Clear any pending save
    if (cronSaveTimeout) {
        clearTimeout(cronSaveTimeout);
    }

    // Schedule a new save after a short delay
    cronSaveTimeout = setTimeout(function() {
        saveCronValue();
    }, 500); // Wait 500ms before saving
}

// Set up single event listener with debouncing
$('#{$this->runtemplate->getMyKey()}_cron').on('change input', function(e) {
    console.log('Cron component event detected:', e.type);
    debouncedSaveCronValue();
});

// Listen for custom events that the cron component might emit
$('#{$this->runtemplate->getMyKey()}_cron').on('cron-changed value-changed', function(e) {
    console.log('Cron component custom event:', e.type);
    debouncedSaveCronValue();
});

// Listen to the internal input field of the cron component when it becomes available
setTimeout(function() {
    var cronElement = $('#{$this->runtemplate->getMyKey()}_cron')[0];
    if (cronElement) {
        // Wait for the web component to be fully initialized
        var inputElement = cronElement.querySelector('.cronInsideInput');
        if (inputElement) {
            console.log('Setting up cron internal input listener');
            $(inputElement).on('input change blur', function() {
                console.log('Internal cron input changed:', this.value);
                debouncedSaveCronValue();
            });
        } else {
            // If not available yet, try again in another second
            setTimeout(arguments.callee, 1000);
        }
    }
}, 1000);

EOD);

        parent::finalize();
    }
}
